<?php

namespace Database\Factories;

use App\Enums\Degree;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donation_campaign_id' => DonationCampaign::factory(),
            'amount' => fake()->randomElement([1000, 5000, 10000, 25000]),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '01712345678',
            'degree' => Degree::Ms,
            'passing_year' => 2005,
            'payment_method' => DonationPaymentMethod::Online,
            'status' => DonationStatus::AwaitingPayment,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => ['paid_at' => now(), 'status' => DonationStatus::PendingVerification]);
    }

    /**
     * Paid by bank and reported by the donor, waiting for an admin.
     */
    public function bankTransfer(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => DonationPaymentMethod::BankTransfer,
            'transaction_id' => 'BT'.fake()->numerify('########'),
            'bank_name' => 'Sonali Bank PLC',
            'status' => DonationStatus::PendingVerification,
        ]);
    }
}
