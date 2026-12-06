<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;

class ExchangeQueries
{
    public function __construct(private readonly Gate $gate) {}

    /** @return array<string, mixed> */
    public function dashboard(User $user, ?string $invitationToken): array
    {
        $invitation = Invitation::fromToken($invitationToken);

        return [
            'canCreateExchange' => $this->gate->forUser($user)->allows('create', Exchange::class),
            'exchanges' => Exchange::query()
                ->where(fn (Builder $query) => $query
                    ->where('owner_id', $user->id)
                    ->orWhereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id)))
                ->orderByDesc('id')->get(['id', 'name', 'owner_id', 'drawn_at'])
                ->map(fn (Exchange $exchange) => [
                    'id' => $exchange->id,
                    'name' => $exchange->name,
                    'isOrganizer' => $exchange->owner_id === $user->id,
                    'drawn' => $exchange->drawn_at !== null,
                ]),
            'invitation' => $invitation ? [
                'email' => $invitation->email,
                'name' => $invitation->participant->exchange->name,
                'matchesAccount' => strcasecmp($invitation->email, $user->email) === 0,
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    public function detail(User $user, Exchange $exchange): array
    {
        $organizer = $this->gate->forUser($user)->allows('manage', $exchange);
        $membership = $exchange->participants()->where('user_id', $user->id)->first();
        if (! $organizer && ! $membership) {
            throw new AuthorizationException;
        }

        $recipient = $membership && $exchange->drawn_at
            ? $exchange->assignments()->where('giver_id', $membership->id)->with('recipient.wishlistItems')->first()?->recipient
            : null;

        return [
            'exchange' => ['id' => $exchange->id, 'name' => $exchange->name, 'drawn' => $exchange->drawn_at !== null],
            'participants' => $organizer
                ? $exchange->participants()->with('invitation')->orderBy('id')->get()->map(fn (Participant $participant) => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'joined' => $participant->user_id !== null,
                    'email' => $participant->invitation?->email,
                    'invited' => (bool) $participant->invitation?->expires_at->isFuture(),
                ])
                : null,
            'membership' => $membership ? ['wishlist' => $membership->wishlistItems()->orderBy('id')->get(['id', 'description', 'url'])] : null,
            'recipient' => $recipient ? [
                'name' => $recipient->name,
                'wishlist' => $recipient->wishlistItems->map->only(['id', 'description', 'url']),
            ] : null,
        ];
    }
}
