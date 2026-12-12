<?php

use App\Enums\EventRegistrationStatus;
use App\Enums\MembershipStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\EventRegistrationConfirmed;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Http::preventStrayRequests();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function signupData(MembershipPlan $plan, array $overrides = []): array
{
    return array_merge([
        'name' => 'Rafiq Islam',
        'email' => 'rafiq@example.com',
        'phone' => '01712345678',
        'degree' => 'ms',
        'passing_year' => '1999',
        'membership_plan_id' => $plan->id,
        'guests' => 1,
    ], $overrides);
}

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

test('visitors can choose between registering as a new or an existing member', function () {
    MembershipPlan::factory()->create(['name' => 'General member', 'price' => 1500]);
    $event = Event::factory()->paid(memberFee: 3000)->create();

    $this->get(route('events.signup', $event))
        ->assertOk()
        ->assertSee('Are you an existing registered member?')
        ->assertSeeInOrder(['New member', 'Existing member'])
        ->assertSee('General member')
        ->assertSee('Proceed to payment');
});

test('existing members who are logged out are sent to log in and back to the form', function () {
    $event = Event::factory()->create();

    $this->get(route('events.signup.login', $event))->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(route('events.signup.login', $event));
});

test('a new member pays the membership and registration fees in one payment', function () {
    fakeSignupGateway('6500.00');
    $plan = MembershipPlan::factory()->create(['price' => 1500]);
    $event = Event::factory()->paid(memberFee: 3000, guestFee: 2000, maxGuests: 2)->create();

    $this->post(route('events.signup.store', $event), signupData($plan))
        ->assertRedirect('https://sandbox.paystation.com.bd/checkout/xyz');

    $user = User::query()->where('email', 'rafiq@example.com')->sole();
    $registration = EventRegistration::query()->sole();

    $this->assertGuest();

    expect($user->latestMembership->status)->toBe(MembershipStatus::PendingPayment)
        ->and($registration->membership->is($user->latestMembership))->toBeTrue()
        ->and($registration->amount)->toBe(5000)
        ->and($registration->paymentAmount())->toBe(6500)
        ->and(Payment::query()->sole()->amount)->toBe(6500);
});

test('the payment activates the membership and confirms the seat straight away', function () {
    fakeSignupGateway('6500.00');
    $plan = MembershipPlan::factory()->create(['price' => 1500]);
    $event = Event::factory()->paid(memberFee: 3000, guestFee: 2000, maxGuests: 2)->create();

    $this->post(route('events.signup.store', $event), signupData($plan));
    payForSignup();

    $registration = EventRegistration::query()->sole();

    expect($registration->membership->status)->toBe(MembershipStatus::Active)
        ->and($registration->status)->toBe(EventRegistrationStatus::Confirmed)
        ->and($registration->user->fresh()->member_no)->not->toBeNull()
        ->and($event->seatsTaken())->toBe(2);

    Notification::assertSentTo($registration->user, EventRegistrationConfirmed::class);
});

test('approving the membership confirms the registration', function () {
    fakeSignupGateway('6500.00');
    $plan = MembershipPlan::factory()->create(['price' => 1500]);
    $event = Event::factory()->paid(memberFee: 3000, guestFee: 2000, maxGuests: 2)->create();

    $this->post(route('events.signup.store', $event), signupData($plan));
    payForSignup();

    $registration = EventRegistration::query()->sole();
    $registration->membership->approve(User::factory()->create(['is_admin' => true]));

    expect($registration->fresh()->status)->toBe(EventRegistrationStatus::Confirmed);

    Notification::assertSentTo($registration->user, EventRegistrationConfirmed::class);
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

test('a member awaiting verification pays only the registration fee and is confirmed once verified', function () {
    $membership = Membership::factory()->pendingVerification()->create();
    MemberProfile::factory()->for($membership->user)->create();
    $event = Event::factory()->paid(memberFee: 3000, guestFee: 2000, maxGuests: 2)->create();
    fakeSignupGateway('3000.00');

    $this->actingAs($membership->user)
        ->post(route('events.register', $event))
        ->assertRedirect('https://sandbox.paystation.com.bd/checkout/xyz');

    expect(Payment::query()->sole()->amount)->toBe(3000);

    payForSignup();

    expect(EventRegistration::query()->sole()->status)->toBe(EventRegistrationStatus::AwaitingVerification);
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

test('the new member form keeps its errors and creates nothing when invalid', function () {
    $plan = MembershipPlan::factory()->create();
    $event = Event::factory()->paid()->create();

    $this->post(route('events.signup.store', $event), signupData($plan, ['passing_year' => '']))
        ->assertSessionHasErrors('passing_year');

    expect(User::query()->count())->toBe(0)
        ->and(EventRegistration::query()->count())->toBe(0);
});
