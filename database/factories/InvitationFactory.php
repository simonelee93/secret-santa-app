<?php

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['participant_id' => Participant::factory(), 'email' => fake()->safeEmail(), 'token_hash' => hash('sha256', Str::random(64)), 'expires_at' => now()->addWeek()];
    }
}
