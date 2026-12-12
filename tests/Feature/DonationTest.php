<?php

use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Enums\PaymentStatus;
use App\Enums\SitePage;
use App\Filament\Resources\Donations\Pages\ListDonations;
use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Models\MemberProfile;
use App\Models\PageContent;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\DonationReceived;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Http::preventStrayRequests();
});

function fakeDonationGatewaySession(): void
{
    Http::fake([
        'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'status' => 'success', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/gift']),
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function donationData(array $overrides = []): array
{
    return array_merge([
        'donation_campaign_id' => DonationCampaign::query()->open()->value('id'),
        'name' => 'Rahima Akter',
        'email' => 'rahima@example.com',
        'phone' => '01711111111',
        'degree' => 'ms',
        'passing_year' => '2005',
        'amount' => '5000',
        'payment_method' => DonationPaymentMethod::BankTransfer->value,
        'bank_name' => 'Sonali Bank PLC',
        'bank_account_number' => '0123456789',
        'bank_branch_name' => 'Rajshahi University Branch',
        'payment_date' => now()->toDateString(),
        'transaction_id' => 'BT12345678',
        'notes' => 'For the scholarship of 2026.',
    ], $overrides);
}

test('the donation page shows the form fields like the association form and the payment information beside it', function () {
    $this->get(route('donate'))
        ->assertOk()
        ->assertSee('Personal Donation')
        ->assertSeeInOrder(['Select Donation Campaign *', 'Donor Name *', 'Email Address (Optional)', 'Phone Number *', 'Degree Earned *', 'Passing Year *', 'Donation Amount (BDT) *', 'Payment Method *'])
        ->assertSeeInOrder(['Bank &amp; Payment Information', 'Bank Name', 'Bank Account Number', 'Bank Branch Name', 'Payment Date', 'Upload Payment Slip', 'Transaction ID *', 'Additional Notes (Optional)', 'Submit Donation'], false)
        ->assertSeeInOrder(['Online Payment', 'Bank Transfer', 'BEFTN', 'RTGS', 'NPSB', 'Bank Deposit', 'Other'])
        ->assertSeeInOrder(['Personal Donation Payment Information', 'Sonali Bank PLC', '200810179', 'Help &amp; Support', 'Donation Transparency', 'Secure Admin Verification'], false)
        ->assertSee('Student scholarship fund');
});

test('the header links to the donation page and sends Membership straight to registration', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('donate'))
        ->assertSee('href="'.route('register').'"', false)
        ->assertDontSee('New member')
        ->assertDontSee('Existing member');
});

test('a bank donation is saved with its slip and waits for verification', function () {
    Storage::fake('public');

    $this->post(route('donate.store'), donationData(['payment_slip' => UploadedFile::fake()->create('slip.pdf', 200, 'application/pdf')]))
        ->assertRedirect(route('donate'))
        ->assertSessionHas('status');

    $donation = Donation::query()->sole();

    expect($donation->status)->toBe(DonationStatus::PendingVerification)
        ->and($donation->payment_method)->toBe(DonationPaymentMethod::BankTransfer)
        ->and($donation->amount)->toBe(5000)
        ->and($donation->transaction_id)->toBe('BT12345678')
        ->and($donation->passing_year)->toBe(2005)
        ->and($donation->isPaid())->toBeFalse();

    Storage::disk('public')->assertExists($donation->payment_slip_path);
    expect(Payment::query()->count())->toBe(0);
});

test('an online donation is sent to PayStation without needing a transaction ID or email', function () {
    fakeDonationGatewaySession();

    $this->post(route('donate.store'), donationData([
        'payment_method' => DonationPaymentMethod::Online->value,
        'transaction_id' => '',
        'email' => '',
    ]))->assertRedirect('https://sandbox.paystation.com.bd/checkout/gift');

    $donation = Donation::query()->sole();

    expect($donation->status)->toBe(DonationStatus::AwaitingPayment)
        ->and($donation->email)->toBeNull()
        ->and(Payment::query()->sole()->payable->is($donation))->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request['cust_phone'] === '01711111111'
        && (int) $request['payment_amount'] === 5000
        && str_starts_with($request['reference'], 'Donation')
        && str_starts_with($request['invoice_number'], 'DON'));
});

test('a signed-in member gets their details prefilled and the gift is linked to their account', function () {
    $member = User::factory()->create(['name' => 'Karim Uddin']);
    MemberProfile::factory()->for($member)->create(['phone' => '01822222222', 'batch' => '1998', 'degree' => 'phd']);

    $this->actingAs($member)
        ->get(route('donate'))
        ->assertSee('value="Karim Uddin"', false)
        ->assertSee('value="01822222222"', false)
        ->assertSee('<option value="1998" selected', false);

    $this->actingAs($member)->post(route('donate.store'), donationData());

    expect(Donation::query()->sole()->user_id)->toBe($member->id);
});

test('a donation needs the required fields', function (array $input, string $errorField) {
    $this->post(route('donate.store'), donationData($input))
        ->assertSessionHasErrors($errorField);

    expect(Donation::query()->count())->toBe(0);
})->with([
    'missing campaign' => [['donation_campaign_id' => ''], 'donation_campaign_id'],
    'unknown campaign' => [['donation_campaign_id' => '9999'], 'donation_campaign_id'],
    'missing name' => [['name' => ''], 'name'],
    'missing phone' => [['phone' => ''], 'phone'],
    'unknown degree' => [['degree' => 'diploma'], 'degree'],
    'passing year too early' => [['passing_year' => '1950'], 'passing_year'],
    'amount below the minimum' => [['amount' => '5'], 'amount'],
    'unknown payment method' => [['payment_method' => 'cheque'], 'payment_method'],
    'bank payment without transaction ID' => [['transaction_id' => ''], 'transaction_id'],
    'slip of the wrong type' => [['payment_slip' => UploadedFile::fake()->create('slip.exe', 10)], 'payment_slip'],
]);

test('the donor is returned to the form when the gateway cannot start a session', function () {
    Http::fake([
        'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '1002', 'status' => 'failed', 'message' => 'Invalid merchant']),
    ]);

    $this->post(route('donate.store'), donationData(['payment_method' => DonationPaymentMethod::Online->value, 'transaction_id' => '']))
        ->assertRedirect(route('donate'))
        ->assertSessionHas('error');

    expect(Payment::query()->sole()->status)->toBe(PaymentStatus::Failed);
});

test('a confirmed online payment waits for verification and the receipt is sent on verification', function () {
    Notification::fake();
    $donation = Donation::factory()->create(['amount' => 5000, 'email' => 'giver@example.com']);
    Payment::factory()->create([
        'user_id' => null,
        'payable_type' => $donation->getMorphClass(),
        'payable_id' => $donation->id,
        'amount' => 5000,
        'tran_id' => 'RUGGIFT1',
    ]);

    Http::fake([
        'sandbox.paystation.com.bd/transaction-status' => Http::response(['status_code' => '200', 'data' => ['invoice_number' => 'RUGGIFT1', 'trx_status' => 'Success', 'trx_id' => 'TRX1', 'payment_amount' => '5000', 'payment_method' => 'bKash']]),
    ]);

    $this->get(route('payments.paystation.callback', ['status' => 'Successful', 'invoice_number' => 'RUGGIFT1']))
        ->assertRedirect(route('donate'))
        ->assertSessionHas('status');

    $donation->refresh();

    expect($donation->status)->toBe(DonationStatus::PendingVerification)
        ->and($donation->transaction_id)->toBe('TRX1')
        ->and($donation->isPaid())->toBeTrue();

    Notification::assertNothingSent();

    $donation->verify(User::factory()->admin()->create());

    expect($donation->fresh()->status)->toBe(DonationStatus::Verified);
    Notification::assertSentOnDemand(DonationReceived::class, fn (DonationReceived $notification, array $channels, object $notifiable): bool => array_key_exists('giver@example.com', $notifiable->routes['mail']));
});

test('admins verify or reject submitted donations', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $toVerify = Donation::factory()->bankTransfer()->create(['email' => null]);
    $toReject = Donation::factory()->bankTransfer()->create();

    Livewire::test(ListDonations::class)
        ->assertCanSeeTableRecords([$toVerify, $toReject])
        ->callTableAction('verify', $toVerify)
        ->callTableAction('reject', $toReject, ['reason' => 'No such transaction.']);

    expect($toVerify->fresh())
        ->status->toBe(DonationStatus::Verified)
        ->verified_by->toBe($admin->id)
        ->and($toReject->fresh())
        ->status->toBe(DonationStatus::Rejected)
        ->rejection_reason->toBe('No such transaction.');

    Notification::assertNothingSent();
});

test('admins edit the payment information shown beside the form', function () {
    PageContent::query()->create(['page' => SitePage::Donate, 'content' => ['payment' => ['account_name' => 'RUGESAA Fund', 'account_number' => '3302101000123']]]);

    $this->get(route('donate'))
        ->assertSeeInOrder(['Account Name', 'RUGESAA Fund', 'Account Number', '3302101000123']);
});

test('the site menu links Funds to donations and the Register button to registration', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Funds')
        ->assertSee(route('donate'))
        ->assertSee(route('register'));
});
