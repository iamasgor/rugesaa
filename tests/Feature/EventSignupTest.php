<?php

use App\Enums\EventRegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Http::preventStrayRequests();
});

function fakeSignupGateway(string $tranAmount): void
{
    Http::fake([
        'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'status' => 'success', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/xyz']),
        'sandbox.paystation.com.bd/transaction-status' => fn () => Http::response(['status_code' => '200', 'data' => [
            'invoice_number' => Payment::query()->sole()->tran_id,
            'trx_status' => 'Success',
            'trx_id' => 'TRX1',
            'payment_amount' => $tranAmount,
            'payment_method' => 'bKash',
        ]]),
    ]);
}

function payForSignup(): void
{
    test()->get(route('payments.paystation.callback', ['status' => 'Successful', 'invoice_number' => Payment::query()->sole()->tran_id, 'trx_id' => 'TRX1']));
}

test('visitors are told registration is for members only', function () {
    $event = Event::factory()->paid(memberFee: 3000)->create();

    $this->get(route('events.signup', $event))
        ->assertOk()
        ->assertSee('Registration is for members only')
        ->assertSee(route('events.signup.login', $event))
        ->assertSee(route('register'))
        ->assertDontSee('New member')
        ->assertDontSee('Proceed to payment');
});

test('existing members who are logged out are sent to log in and back to the form', function () {
    $event = Event::factory()->create();

    $this->get(route('events.signup.login', $event))->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(route('events.signup.login', $event));
});

test('rejecting the membership releases the seat', function () {
    $membership = Membership::factory()->pendingVerification()->create();
    $registration = EventRegistration::factory()
        ->for(Event::factory()->paid())
        ->for($membership->user)
        ->create(['membership_id' => $membership->id, 'status' => EventRegistrationStatus::AwaitingVerification]);

    $membership->reject(User::factory()->create(['is_admin' => true]), 'Batch not found in records.');

    expect($registration->fresh()->status)->toBe(EventRegistrationStatus::Cancelled);
});

test('a member whose membership is not active yet cannot register', function () {
    $membership = Membership::factory()->pendingVerification()->create();
    $event = Event::factory()->paid(memberFee: 3000)->create();

    $this->actingAs($membership->user)
        ->get(route('events.signup', $event))
        ->assertSee("Your membership isn't active", false);

    $this->actingAs($membership->user)
        ->post(route('events.register', $event))
        ->assertRedirect(route('events.show', $event))
        ->assertSessionHas('error', 'Event registration opens once your membership is active.');

    expect(EventRegistration::query()->count())->toBe(0);
});

test('an active member registering pays only the registration fee and is confirmed at once', function () {
    $user = User::factory()->create();
    Membership::factory()->active()->for($user)->create();
    MemberProfile::factory()->for($user)->create();
    $event = Event::factory()->paid(memberFee: 3000, guestFee: 2000, maxGuests: 2)->create();
    fakeSignupGateway('3000.00');

    $this->actingAs($user)
        ->get(route('events.signup', $event))
        ->assertSee('you pay only the registration fee');

    $this->actingAs($user)->post(route('events.register', $event));
    payForSignup();

    expect(EventRegistration::query()->sole()->status)->toBe(EventRegistrationStatus::Confirmed);
});

test('an active member sees their member details on the registration form', function () {
    $user = User::factory()->create(['name' => 'Rafiq Islam', 'member_no' => 'GM1999001']);
    Membership::factory()->active()->for($user)->create();
    MemberProfile::factory()->for($user)->create(['phone' => '01712345678', 'batch' => '1999']);
    $event = Event::factory()->paid()->create();

    $this->actingAs($user)
        ->get(route('events.signup', $event))
        ->assertOk()
        ->assertSeeInOrder(['Your details', 'Rafiq Islam', 'GM1999001', '01712345678', '1999']);
});
