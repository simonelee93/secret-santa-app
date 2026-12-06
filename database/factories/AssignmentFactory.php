<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Exchange;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exchange_id' => Exchange::factory(),
            'giver_id' => fn (array $attributes) => Participant::factory()->create(['exchange_id' => $attributes['exchange_id']])->id,
            'recipient_id' => fn (array $attributes) => Participant::factory()->create(['exchange_id' => $attributes['exchange_id']])->id,
        ];
    }
}
