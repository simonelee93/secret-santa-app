<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\Invitation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly UrlGenerator $urls,
    ) {}

    public function send(Exchange $exchange, Participant $participant, string $email): void
    {
        $email = Str::lower($email);
        $token = Str::random(64);

        DB::transaction(function () use ($exchange, $participant, $email, $token) {
            Exchange::query()->whereKey($exchange->id)->update(['updated_at' => now()]);
            $participant = $exchange->participants()->findOrFail($participant->id);

            if ($participant->user_id !== null) {
                throw ValidationException::withMessages(['email' => 'This participant has already joined.']);
            }

            $emailIsInUse = $exchange->participants()->whereKeyNot($participant->id)
                ->whereHas('invitation', fn ($invitations) => $invitations->where('email', $email)
                    ->where(fn ($active) => $active->whereNotNull('accepted_at')->orWhere('expires_at', '>', now())))
                ->exists();

            if ($emailIsInUse) {
                throw ValidationException::withMessages(['email' => 'This email is already assigned to another participant in the exchange.']);
            }

            $participant->invitation()->updateOrCreate([], [
                'email' => $email,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(7),
            ]);
        }, 5);

        $url = $this->urls->route('invitations.open', $token);
        $this->mailer->raw("You've been invited to {$exchange->name} on SecretSanta. Open this link within seven days to join:\n\n{$url}", function (Message $message) use ($email) {
            $message->to($email)->subject('Your SecretSanta invitation');
        });
    }

    public function accept(?string $token, User $user): int
    {
        $invitation = Invitation::fromToken($token);

        if (! $invitation || strcasecmp($invitation->email, $user->email) !== 0) {
            throw ValidationException::withMessages(['invitation' => 'Open a valid invitation for your account email.']);
        }

        $exchangeId = $invitation->participant->exchange_id;
        DB::transaction(function () use ($exchangeId, $token, $user) {
            Exchange::query()->whereKey($exchangeId)->update(['updated_at' => now()]);
            $invitation = Invitation::fromToken($token);

            if (! $invitation || strcasecmp($invitation->email, $user->email) !== 0) {
                throw ValidationException::withMessages(['invitation' => 'This invitation has expired or already been used.']);
            }

            if (Participant::query()->where('exchange_id', $exchangeId)->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['invitation' => 'Your account has already joined this exchange.']);
            }

            $invitation->participant->forceFill(['user_id' => $user->id])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();
        }, 5);

        return $exchangeId;
    }
}
