<?php

namespace Database\Factories;

use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rental> */
class RentalFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'code' => 'KMI-'.fake()->unique()->numerify('##########'),
            'start_date' => today()->addWeek(),
            'end_date' => today()->addWeek()->addDays(2),
            'total_price' => 150000,
            'status' => 'pending',
            'notes' => null,
        ];
    }
}
