<?php

namespace Database\Factories;

use App\Models\Exchange;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exchange>
 */
class ExchangeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['owner_id' => User::factory()->state(['is_organizer' => true]), 'name' => fake()->words(3, true)];
    }
}
