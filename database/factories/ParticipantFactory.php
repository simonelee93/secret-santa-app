<?php

namespace Database\Factories;

use App\Models\Exchange;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['exchange_id' => Exchange::factory(), 'name' => fake()->name()];
    }
}
