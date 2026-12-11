<?php

namespace Database\Factories;

use App\Models\DonationCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationCampaign>
 */
class DonationCampaignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city().' fund',
            'description' => fake()->sentence(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
