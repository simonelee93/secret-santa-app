<?php

namespace Tests\Feature\Auth;

use App\Models\Exchange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_requires_an_invitation(): void
    {
        $this->get(route('register'))->assertRedirect(route('login'));
        $this->post(route('register.store'), $this->registrationData('test@example.com'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_invited_participant_can_register_with_the_invited_email(): void
    {
        $token = Str::random(64);
        $owner = User::factory()->create();
        $exchange = Exchange::create(['name' => 'Family', 'owner_id' => $owner->id]);
        $participant = $exchange->participants()->create(['name' => 'Test User']);
        $participant->invitation()->create([
            'email' => 'test@example.com',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
        ]);

        $this->get(route('invitations.open', $token))->assertRedirect(route('register'));
        $this->get(route('register'))->assertOk();
        $this->post(route('register.store'), $this->registrationData('other@example.com'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('register.store'), $this->registrationData('test@example.com'))
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->post(route('invitations.accept'))->assertRedirect(route('verification.notice'));
        $this->assertNull($participant->refresh()->user_id);

        $account = User::query()->where('email', 'test@example.com')->sole();
        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $account->id,
            'hash' => sha1($account->email),
        ]);
        $this->get($verificationUrl)->assertRedirect();
        $this->post(route('invitations.accept'))->assertRedirect(route('exchanges.show', $exchange));
        $this->assertSame($account->id, $participant->refresh()->user_id);
    }

    /** @return array<string, string> */
    private function registrationData(string $email): array
    {
        return [
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }
}
