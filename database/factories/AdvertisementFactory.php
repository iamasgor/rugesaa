<?php

namespace Database\Factories;

use App\Enums\AdvertisementSize;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Models\Advertisement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Advertisement>
 */
class AdvertisementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_name' => fake()->company(),
            'contact_person' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '01712345678',
            'size' => fake()->randomElement(AdvertisementSize::cases()),
            'amount' => fake()->randomElement([5000, 10000, 20000]),
            'payment_method' => DonationPaymentMethod::Online,
            'status' => DonationStatus::AwaitingPayment,
        ];
    }

    /**
     * Paid by bank and reported by the advertiser, waiting for an admin.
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

    public function verified(): static
    {
        return $this->bankTransfer()->state(fn (array $attributes) => [
            'status' => DonationStatus::Verified,
        ]);
    }
}
