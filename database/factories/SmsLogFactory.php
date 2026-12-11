<?php

namespace Database\Factories;

use App\Enums\SmsStatus;
use App\Models\SmsLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsLog>
 */
class SmsLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mobile' => '8801'.fake()->numerify('#########'),
            'recipient_name' => fake()->name(),
            'sms_type' => 'login_details',
            'message' => fake()->sentence(),
            'gateway' => 'apinet',
            'status' => SmsStatus::Sent,
            'response_code' => 200,
            'response' => 'SUCCESS',
            'sent_at' => now(),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SmsStatus::Failed,
            'response_code' => 500,
            'response' => 'Server error',
            'sent_at' => null,
        ]);
    }
}
