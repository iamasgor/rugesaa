<?php

namespace Database\Factories;

use App\Models\BatchRepresentative;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchRepresentative>
 */
class BatchRepresentativeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'passing_year' => fake()->numberBetween(1970, (int) now()->year),
            'phone' => '01'.fake()->randomElement(['3', '5', '6', '7', '8', '9']).fake()->numerify('########'),
        ];
    }
}
