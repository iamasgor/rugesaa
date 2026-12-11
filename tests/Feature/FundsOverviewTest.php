<?php

use App\Enums\DonationStatus;
use App\Models\Advertisement;
use App\Models\Donation;
use App\Models\DonationCampaign;

test('the overview totals verified and pending donations and advertisements', function () {
    Donation::factory()->bankTransfer()->create(['amount' => 5000, 'status' => DonationStatus::Verified, 'verified_at' => now()]);
    Donation::factory()->bankTransfer()->create(['amount' => 2000]);
    Donation::factory()->create(['amount' => 99999]);
    Advertisement::factory()->verified()->create(['amount' => 10000, 'verified_at' => now()]);
    Advertisement::factory()->bankTransfer()->create(['amount' => 3000]);
    Advertisement::factory()->bankTransfer()->create(['amount' => 77777, 'status' => DonationStatus::Rejected]);

    $this->get(route('funds.overview'))
        ->assertOk()
        ->assertViewHas('combined', [
            'verified_amount' => 15000,
            'pending_amount' => 5000,
            'verified_count' => 2,
            'pending_count' => 2,
        ])
        ->assertSee('BDT 15,000')
        ->assertDontSee('99,999')
        ->assertDontSee('77,777');
});

test('the overview lists recent verified contributions without contact details or transaction IDs', function () {
    Donation::factory()->bankTransfer()->create([
        'name' => 'Rahima Akter',
        'email' => 'rahima@example.com',
        'phone' => '01799999999',
        'donation_campaign_id' => DonationCampaign::factory()->create(['name' => 'Flood relief fund']),
        'transaction_id' => 'SECRET123',
        'status' => DonationStatus::Verified,
        'verified_at' => now(),
    ]);
    Donation::factory()->bankTransfer()->create(['name' => 'Pending Person']);
    Advertisement::factory()->verified()->create(['business_name' => 'Padma Traders', 'email' => 'padma@example.com', 'verified_at' => now()]);

    $this->get(route('funds.overview'))
        ->assertOk()
        ->assertSee('Rahima Akter')
        ->assertSee('Flood relief fund')
        ->assertSee('Padma Traders')
        ->assertDontSee('Pending Person')
        ->assertDontSee('rahima@example.com')
        ->assertDontSee('01799999999')
        ->assertDontSee('SECRET123')
        ->assertDontSee('padma@example.com');
});

test('the overview works with no contributions yet', function () {
    $this->get(route('funds.overview'))
        ->assertOk()
        ->assertSee('Verified donations will appear here.')
        ->assertSee('Verified advertisements will appear here.');
});
