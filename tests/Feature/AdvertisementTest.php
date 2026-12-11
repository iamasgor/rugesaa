<?php

use App\Enums\AdvertisementSize;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Filament\Resources\Advertisements\Pages\ListAdvertisements;
use App\Models\Advertisement;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Http::preventStrayRequests();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function advertisementData(array $overrides = []): array
{
    return array_merge([
        'business_name' => 'Padma Traders',
        'contact_person' => 'Karim Uddin',
        'email' => 'Karim@Example.com',
        'phone' => '01711111111',
        'website' => 'https://padma.example.com',
        'address' => 'Shaheb Bazar, Rajshahi',
        'size' => AdvertisementSize::HalfPage->value,
        'ad_text' => 'Best wishes for the reunion.',
        'amount' => '10000',
        'payment_method' => DonationPaymentMethod::BankTransfer->value,
        'bank_name' => 'Sonali Bank PLC',
        'payment_date' => now()->toDateString(),
        'transaction_id' => 'BT99887766',
    ], $overrides);
}

test('the Funds menu links to personal donation, advertisement and overview', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Funds', 'Personal Donation', 'Advertisement', 'Overview'])
        ->assertSee(route('donate'))
        ->assertSee(route('advertise'))
        ->assertSee(route('funds.overview'));
});

test('the advertisement page shows the application form and the payment information', function () {
    $this->get(route('advertise'))
        ->assertOk()
        ->assertSeeInOrder(['Business / Organization Name *', 'Contact Person *', 'Email Address *', 'Phone Number *', 'Advertisement Type *', 'Advertisement Amount (BDT) *', 'Upload Advertisement Artwork / Design', 'Payment Method *', 'Transaction ID *', 'Submit Advertisement Application'])
        ->assertSee(AdvertisementSize::InsideBackCover->getLabel())
        ->assertSeeInOrder(['Advertisement Payment Information', 'Sonali Bank PLC']);
});

test('a bank-paid application is saved with its artwork and slip and waits for verification', function () {
    Storage::fake('public');

    $this->post(route('advertise.store'), advertisementData([
        'artwork' => UploadedFile::fake()->image('ad.png'),
        'payment_slip' => UploadedFile::fake()->create('slip.pdf', 100, 'application/pdf'),
    ]))
        ->assertRedirect(route('advertise'))
        ->assertSessionHas('status');

    $advertisement = Advertisement::query()->sole();

    expect($advertisement)
        ->business_name->toBe('Padma Traders')
        ->email->toBe('karim@example.com')
        ->size->toBe(AdvertisementSize::HalfPage)
        ->amount->toBe(10000)
        ->status->toBe(DonationStatus::PendingVerification);
    Storage::disk('public')->assertExists([$advertisement->artwork_path, $advertisement->payment_slip_path]);
});

test('an online application is sent to PayStation without a transaction ID', function () {
    Http::fake([
        'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'status' => 'success', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/ad']),
    ]);

    $this->post(route('advertise.store'), advertisementData(['payment_method' => DonationPaymentMethod::Online->value, 'transaction_id' => '']))
        ->assertRedirect('https://sandbox.paystation.com.bd/checkout/ad');

    $advertisement = Advertisement::query()->sole();
    expect($advertisement->status)->toBe(DonationStatus::AwaitingPayment)
        ->and($advertisement->payments()->sole()->amount)->toBe(10000);
    Http::assertSent(fn (Request $request): bool => $request['cust_name'] === 'Karim Uddin' && str_contains($request['checkout_items'], 'Padma Traders'));
});

test('a confirmed online payment returns to the advertisement page and waits for verification', function () {
    $advertisement = Advertisement::factory()->create(['amount' => 10000]);
    Payment::factory()->create([
        'user_id' => null,
        'payable_type' => $advertisement->getMorphClass(),
        'payable_id' => $advertisement->id,
        'amount' => 10000,
        'tran_id' => 'RUGAD1',
    ]);
    Http::fake([
        'sandbox.paystation.com.bd/transaction-status' => Http::response(['status_code' => '200', 'data' => ['invoice_number' => 'RUGAD1', 'trx_status' => 'Success', 'trx_id' => 'TRX9', 'payment_amount' => '10000', 'payment_method' => 'bKash']]),
    ]);

    $this->get(route('payments.paystation.callback', ['status' => 'Successful', 'invoice_number' => 'RUGAD1']))
        ->assertRedirect(route('advertise'))
        ->assertSessionHas('status');

    expect($advertisement->fresh())
        ->status->toBe(DonationStatus::PendingVerification)
        ->transaction_id->toBe('TRX9');
});

test('an application needs the required fields', function (array $input, string $errorField) {
    $this->post(route('advertise.store'), advertisementData($input))->assertSessionHasErrors($errorField);

    expect(Advertisement::query()->count())->toBe(0);
})->with([
    'business name' => [['business_name' => ''], 'business_name'],
    'email' => [['email' => 'not-an-email'], 'email'],
    'size' => [['size' => 'billboard'], 'size'],
    'amount' => [['amount' => '0'], 'amount'],
    'transaction id for bank payments' => [['transaction_id' => ''], 'transaction_id'],
    'website must be a link' => [['website' => 'padma traders'], 'website'],
]);

test('admins verify or reject advertisement applications', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $toVerify = Advertisement::factory()->bankTransfer()->create();
    $toReject = Advertisement::factory()->bankTransfer()->create();

    Livewire::test(ListAdvertisements::class)
        ->assertCanSeeTableRecords([$toVerify, $toReject])
        ->callTableAction('verify', $toVerify)
        ->callTableAction('reject', $toReject, ['reason' => 'No such transaction.']);

    expect($toVerify->fresh())
        ->status->toBe(DonationStatus::Verified)
        ->verified_by->toBe($admin->id)
        ->and($toReject->fresh())
        ->status->toBe(DonationStatus::Rejected)
        ->rejection_reason->toBe('No such transaction.');
});
