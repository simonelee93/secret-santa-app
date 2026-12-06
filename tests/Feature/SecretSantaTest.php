<?php

namespace Tests\Feature;

use App\Models\Exchange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SecretSantaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_terminal_command_creates_a_verified_organizer(): void
    {
        $this->artisan('secretsanta:organizer')
            ->expectsQuestion('Organizer email', 'host@example.com')
            ->expectsQuestion('Organizer name', 'Host')
            ->expectsQuestion('Password', 'gift-exchange-password')
            ->expectsQuestion('Confirm password', 'gift-exchange-password')
            ->assertSuccessful();

        $host = User::query()->where('email', 'host@example.com')->firstOrFail();
        $this->assertTrue($host->is_organizer);
        $this->assertTrue($host->hasVerifiedEmail());
    }

    public function test_only_organizers_can_create_exchanges_and_only_owners_can_manage_the_roster(): void
    {
        $guest = User::factory()->create();
        $owner = User::factory()->create(['is_organizer' => true]);

        $this->actingAs($guest)->post(route('exchanges.store'), ['name' => 'Family'])->assertForbidden();
        $this->actingAs($owner)->post(route('exchanges.store'), ['name' => 'Family'])->assertRedirect();

        $exchange = Exchange::query()->sole();
        $this->assertSame($owner->id, $exchange->owner_id);
        $this->post(route('exchanges.participants.store', $exchange), ['name' => 'Morgan'])->assertRedirect();
        $participant = $exchange->participants()->sole();

        $this->actingAs($guest)->get(route('exchanges.show', $exchange))->assertForbidden();
        $this->post(route('exchanges.draw', $exchange))->assertForbidden();
        $this->post(route('exchanges.participants.store', $exchange), ['name' => 'Robin'])->assertForbidden();
        $this->delete(route('exchanges.participants.destroy', [$exchange, $participant]))->assertForbidden();

        $otherExchange = $this->exchange($owner);
        $this->actingAs($owner)->delete(route('exchanges.participants.destroy', [$otherExchange, $participant]))->assertNotFound();
        $this->delete(route('exchanges.participants.destroy', [$exchange, $participant]))->assertRedirect();
        $this->assertModelMissing($participant);
    }

    public function test_a_draw_assigns_everyone_once_and_freezes_the_roster(): void
    {
        $owner = User::factory()->create();
        $exchange = $this->exchange($owner);
        $participants = collect(['Taylor', 'Morgan', 'Robin', 'Avery'])
            ->map(fn (string $name) => $exchange->participants()->create(['name' => $name]));
        $smallExchange = $this->exchange($owner);

        $this->actingAs($owner)->post(route('exchanges.draw', $smallExchange))->assertSessionHasErrors('draw');
        $this->assertNull($smallExchange->refresh()->drawn_at);
        $this->post(route('exchanges.draw', $exchange))->assertRedirect();
        $this->assertNotNull($exchange->refresh()->drawn_at);

        $assignments = $exchange->assignments()->orderBy('id')->get();
        $this->assertEqualsCanonicalizing($participants->pluck('id')->all(), $assignments->pluck('giver_id')->all());
        $this->assertEqualsCanonicalizing($participants->pluck('id')->all(), $assignments->pluck('recipient_id')->all());
        foreach ($assignments as $assignment) {
            $this->assertNotSame($assignment->giver_id, $assignment->recipient_id);
        }

        $this->post(route('exchanges.draw', $exchange))->assertRedirect();
        $this->assertSame($assignments->toArray(), $exchange->assignments()->orderBy('id')->get()->toArray());
        $this->post(route('exchanges.participants.store', $exchange), ['name' => 'Late guest'])->assertSessionHasErrors('roster');
        $this->delete(route('exchanges.participants.destroy', [$exchange, $participants->first()]))->assertSessionHasErrors('roster');
    }

    public function test_invitation_resend_replaces_the_link_and_only_the_matching_account_can_join(): void
    {
        config(['mail.default' => 'array']);
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $exchange = $this->exchange($owner);
        $participant = $exchange->participants()->create(['name' => 'Morgan']);
        $inviteRoute = route('exchanges.participants.invite', [$exchange, $participant]);

        $this->actingAs($recipient)->post($inviteRoute, ['email' => $recipient->email])->assertForbidden();
        $this->actingAs($owner)->post($inviteRoute, ['email' => $recipient->email])->assertSessionHas('status');
        $oldLink = $this->latestInvitationLink();
        $otherParticipant = $exchange->participants()->create(['name' => 'Robin']);
        $this->post(route('exchanges.participants.invite', [$exchange, $otherParticipant]), ['email' => $recipient->email])
            ->assertSessionHasErrors('email');
        $this->travel(8)->days();
        $this->get($oldLink)->assertNotFound();
        $this->post($inviteRoute, ['email' => $recipient->email])->assertSessionHas('status');
        $replacementLink = $this->latestInvitationLink();
        $this->post($inviteRoute, ['email' => $recipient->email])->assertSessionHas('status');
        $link = $this->latestInvitationLink();

        $this->assertNotSame($replacementLink, $link);
        $this->get($replacementLink)->assertNotFound();
        $this->get($oldLink)->assertNotFound();
        $this->get($link)->assertRedirect(route('dashboard'));
        $this->post(route('invitations.accept'))->assertSessionHasErrors('invitation');
        $this->assertNull($participant->refresh()->user_id);

        $this->actingAs($recipient)->get($link)->assertRedirect(route('dashboard'));
        $this->post(route('invitations.accept'))->assertRedirect(route('exchanges.show', $exchange));
        $this->assertSame($recipient->id, $participant->refresh()->user_id);
        $this->get($link)->assertNotFound();
    }

    public function test_wishlists_can_be_edited_only_by_their_owner_and_seen_by_the_assigned_giver(): void
    {
        $owner = User::factory()->create();
        [$giver, $recipient, $third] = User::factory()->count(3)->create()->all();
        $exchange = $this->exchange($owner);
        foreach ([$giver, $recipient, $third] as $user) {
            $exchange->participants()->make(['name' => $user->name])->forceFill(['user_id' => $user->id])->save();
        }

        $this->actingAs($owner)->post(route('exchanges.draw', $exchange))->assertRedirect();
        $recipientMembership = $exchange->participants()->where('user_id', $recipient->id)->sole();
        $assignment = $exchange->assignments()->where('recipient_id', $recipientMembership->id)->sole();
        $assignedGiver = $exchange->participants()->findOrFail($assignment->giver_id);
        $unassignedUser = $assignedGiver->user_id === $giver->id ? $third : $giver;
        $giverUser = $assignedGiver->user_id === $giver->id ? $giver : $third;

        $this->actingAs($recipient)->post(route('exchanges.wishlist.store', $exchange), [])->assertSessionHasErrors(['description', 'url']);
        $this->post(route('exchanges.wishlist.store', $exchange), ['url' => 'ftp://example.com/gift'])->assertSessionHasErrors('url');
        $this->post(route('exchanges.wishlist.store', $exchange), ['description' => 'A puzzle'])->assertRedirect();
        $item = $recipientMembership->wishlistItems()->sole();
        $this->post(route('exchanges.wishlist.update', [$exchange, $item, '_method' => 'PATCH']), ['url' => 'https://example.com/gift'])->assertRedirect();

        $this->actingAs($owner)->get(route('exchanges.show', $exchange))
            ->assertInertia(fn (Assert $page) => $page->where('recipient', null)->where('membership', null));
        $this->actingAs($unassignedUser)->get(route('exchanges.show', $exchange))
            ->assertInertia(fn (Assert $page) => $page->where('recipient.wishlist', []));
        $this->actingAs($giverUser)->get(route('exchanges.show', $exchange))
            ->assertInertia(fn (Assert $page) => $page->where('participants', null)
                ->where('recipient.name', $recipient->name)
                ->where('recipient.wishlist.0.url', 'https://example.com/gift')
                ->where('recipient.wishlist.0.description', null));
        $this->delete(route('exchanges.wishlist.destroy', [$exchange, $item]))->assertNotFound();

        $this->actingAs($recipient)->delete(route('exchanges.wishlist.destroy', [$exchange, $item]))->assertRedirect();
        $this->assertModelMissing($item);
    }

    public function test_deleting_a_linked_account_preserves_the_exchange_and_session(): void
    {
        $owner = User::factory()->create();
        $exchange = $this->exchange($owner);

        $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrors('password');

        $this->assertAuthenticatedAs($owner);
        $this->assertModelExists($exchange);
    }

    private function exchange(User $owner): Exchange
    {
        return Exchange::factory()->create(['name' => 'Family', 'owner_id' => $owner->id]);
    }

    private function latestInvitationLink(): string
    {
        /** @var ArrayTransport $transport */
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $body = $transport->messages()->last()->getOriginalMessage()->getTextBody();
        $this->assertSame(1, preg_match('~https?://[^\s]+~', $body, $matches));

        return $matches[0];
    }
}
