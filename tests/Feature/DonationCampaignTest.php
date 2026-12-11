<?php

use App\Enums\DonationPaymentMethod;
use App\Filament\Resources\DonationCampaigns\Pages\CreateDonationCampaign;
use App\Filament\Resources\DonationCampaigns\Pages\EditDonationCampaign;
use App\Filament\Resources\DonationCampaigns\Pages\ListDonationCampaigns;
use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

test('the former fixed funds are available as campaigns', function () {
    expect(DonationCampaign::query()->open()->pluck('name')->all())
        ->toBe(['Student scholarship fund', 'Field research fund', 'Labs & campus fund']);
});

test('admins add a campaign and it appears on the donation form', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateDonationCampaign::class)
        ->fillForm(['name' => 'Flood relief fund', 'sort_order' => 0])
        ->call('create')
        ->assertHasNoFormErrors();

    $campaign = DonationCampaign::query()->where('name', 'Flood relief fund')->sole();
    expect($campaign->is_active)->toBeTrue();

    $this->get(route('donate'))
        ->assertOk()
        ->assertSeeInOrder(['Select Donation Campaign *', 'Flood relief fund', 'Student scholarship fund']);
});

test('a closed campaign is hidden from the form and cannot be chosen', function () {
    $closed = DonationCampaign::factory()->closed()->create(['name' => 'Old building fund']);

    $this->get(route('donate'))->assertOk()->assertDontSee('Old building fund');

    $this->post(route('donate.store'), [
        'donation_campaign_id' => $closed->id,
        'name' => 'Rahima Akter',
        'phone' => '01711111111',
        'degree' => 'ms',
        'passing_year' => '2005',
        'amount' => '5000',
        'payment_method' => DonationPaymentMethod::BankTransfer->value,
        'transaction_id' => 'BT1',
    ])->assertSessionHasErrors('donation_campaign_id');

    expect(Donation::query()->count())->toBe(0);
});

test('a donation records its campaign', function () {
    $campaign = DonationCampaign::factory()->create();
    $donation = Donation::factory()->for($campaign, 'campaign')->create();

    expect($donation->campaign->is($campaign))->toBeTrue()
        ->and($donation->paymentDescription())->toContain($campaign->name);
});

test('a campaign with donations can be closed but not deleted', function () {
    $this->actingAs(User::factory()->admin()->create());
    $used = DonationCampaign::factory()->create();
    Donation::factory()->for($used, 'campaign')->create();
    $unused = DonationCampaign::factory()->create();

    Livewire::test(EditDonationCampaign::class, ['record' => $used->getRouteKey()])
        ->assertActionHidden(DeleteAction::class)
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($used->fresh()->is_active)->toBeFalse();

    Livewire::test(ListDonationCampaigns::class)
        ->callTableAction('delete', $unused);

    expect(DonationCampaign::query()->find($unused->id))->toBeNull();
});
