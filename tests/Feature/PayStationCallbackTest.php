<?php

use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Models\Membership;
use App\Models\Payment;
use App\Notifications\MemberLoginDetails;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Http::preventStrayRequests();

    $this->membership = Membership::factory()->create(['amount' => 5000]);
    $this->payment = Payment::factory()->forPayable($this->membership)->create(['tran_id' => 'RUGTEST123']);
});

function fakeTransactionStatus(array $overrides = [], string $statusCode = '200'): void
{
    Http::fake([
        'sandbox.paystation.com.bd/transaction-status' => Http::response([
            'status_code' => $statusCode,
            'data' => array_merge([
                'invoice_number' => 'RUGTEST123',
                'trx_status' => 'Success',
                'trx_id' => 'TRX9',
                'payment_amount' => '5000',
                'payment_method' => 'bKash',
            ], $overrides),
        ]),
    ]);
}

function payStationCallback(string $status = 'Successful'): array
{
    return ['status' => $status, 'invoice_number' => 'RUGTEST123', 'trx_id' => 'TRX9'];
}

test('a successful callback is checked with PayStation and activates the membership without verification', function () {
    Notification::fake();
    $this->membership->user->forceFill(['password' => null])->save();
    fakeTransactionStatus();

    $this->get(route('payments.paystation.callback', payStationCallback()))
        ->assertRedirect($this->membership->paymentReturnUrl())
        ->assertSessionHas('status');

    $payment = $this->payment->fresh();

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->val_id)->toBe('TRX9')
        ->and($payment->card_type)->toBe('bKash')
        ->and($this->membership->fresh()->status)->toBe(MembershipStatus::Active);

    $member = $this->membership->user->fresh();

    expect($member->member_no)->not->toBeNull();

    Notification::assertSentTo($member, MemberLoginDetails::class, function (MemberLoginDetails $notification) use ($member): bool {
        return preg_match('/^\d{6}$/', $notification->password) === 1
            && Hash::check($notification->password, $member->password)
            && $notification->memberNumber === $member->member_no;
    });

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/transaction-status')
        && $request['invoice_number'] === 'RUGTEST123'
        && $request->hasHeader('merchantId', 'test-merchant'));
});

test('a successful callback is not trusted when PayStation disagrees', function (array $status, string $statusCode) {
    fakeTransactionStatus($status, $statusCode);

    $this->get(route('payments.paystation.callback', payStationCallback()))
        ->assertSessionHas('error');

    expect($this->payment->fresh()->status)->not->toBe(PaymentStatus::Paid)
        ->and($this->membership->fresh()->status)->toBe(MembershipStatus::PendingPayment);
})->with([
    'still processing' => [['trx_status' => 'Processing'], '200'],
    'failed' => [['trx_status' => 'Failed'], '200'],
    'lower amount' => [['payment_amount' => '10'], '200'],
    'status lookup error' => [[], '2001'],
]);

test('a payment PayStation reports as failed is recorded as failed', function () {
    fakeTransactionStatus(['trx_status' => 'Failed']);

    $this->get(route('payments.paystation.callback', payStationCallback('Failed')));

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Failed);
});

test('a repeated callback does not apply the payment twice', function () {
    fakeTransactionStatus();

    $this->get(route('payments.paystation.callback', payStationCallback()))->assertSessionHas('status');
    $this->get(route('payments.paystation.callback', payStationCallback()))->assertSessionHas('status');

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Paid);
    Http::assertSentCount(1);
});

test('a cancelled callback is recorded without asking PayStation', function () {
    Http::fake();

    $this->get(route('payments.paystation.callback', payStationCallback('Canceled')))
        ->assertRedirect($this->membership->paymentReturnUrl())
        ->assertSessionHas('error');

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Cancelled);
    Http::assertNothingSent();
});

test('a late cancel callback does not undo a paid payment', function () {
    $this->payment->update(['status' => PaymentStatus::Paid]);

    $this->get(route('payments.paystation.callback', payStationCallback('Canceled')));

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

test('the callback also accepts a POST without a CSRF token', function () {
    fakeTransactionStatus();

    $this->withMiddleware()->post(route('payments.paystation.callback'), payStationCallback())
        ->assertSessionHas('status');

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

test('the reconcile job confirms payments whose customer never came back', function () {
    fakeTransactionStatus();
    $this->payment->forceFill(['created_at' => now()->subMinutes(20)])->save();
    $recent = Payment::factory()->forPayable(Membership::factory()->create())->create(['tran_id' => 'RUGRECENT']);

    $this->artisan('payments:reconcile')->expectsOutput('Confirmed 1 pending payment.')->assertSuccessful();

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($recent->fresh()->status)->toBe(PaymentStatus::Pending);
});

test('the reconcile job is scheduled', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('payments:reconcile');
});

test('a payment opened for a cheaper plan does not activate a dearer one chosen since', function () {
    fakeTransactionStatus();
    $this->membership->update(['amount' => 10000]);

    $this->get(route('payments.paystation.callback', payStationCallback()))
        ->assertSessionHas('status', fn (string $message): bool => str_contains($message, 'less than the fee'));

    expect($this->payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->membership->fresh()->status)->toBe(MembershipStatus::PendingPayment);
});
