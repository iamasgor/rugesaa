<?php

use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\MemberLoginDetails;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function registrationData(MembershipPlan $plan, array $overrides = []): array
{
    return array_merge([
        'membership_plan_id' => $plan->id,
        'name' => 'Nusrat Jahan',
        'email' => 'nusrat@example.com',
        'phone' => '01712345678',
        'address' => 'House 12, Road 4, Rajshahi',
        'degree' => 'ms',
        'passing_year' => '2002',
        'position' => 'GIS Analyst',
        'organization' => 'CEGIS',
    ], $overrides);
}

function fakeRegistrationGateway(): void
{
    Http::fake([
        'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'status' => 'success', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/xyz']),
    ]);
}

test('registration page shows the membership categories and form like the association form', function () {
    MembershipPlan::factory()->create(['name' => 'Life Member', 'price' => 5000, 'duration_months' => null, 'sort_order' => 1]);
    MembershipPlan::factory()->create(['name' => 'General Member', 'price' => 1500, 'sort_order' => 2]);
    MembershipPlan::factory()->create(['name' => 'Renew General Membership', 'price' => 500, 'is_renewal' => true, 'sort_order' => 3]);
    MembershipPlan::factory()->inactive()->create(['name' => 'Closed plan']);

    $this->get(route('register'))
        ->assertOk()
        ->assertSeeInOrder(['Life Member', 'BDT 5,000', 'General Member', 'BDT 1,500', 'Renew General Membership', 'log in to renew'])
        ->assertSeeInOrder(['Personal Information', 'Full Name *', 'Email Address', 'Mobile Number *', 'Current / Permanent Address', 'Profile Photo'])
        ->assertSeeInOrder(['Academic &amp; Professional Details', 'Degree Earned *', 'Passing Year *', 'Current Profession / Designation (Optional)', 'Current Organization / Workplace'], false)
        ->assertSee('Proceed to Payment')
        ->assertDontSee('Closed plan')
        ->assertDontSee('name="password"', false);
});

test('a new member registers without a password and is sent straight to payment', function () {
    Storage::fake('public');
    fakeRegistrationGateway();
    $plan = MembershipPlan::factory()->create(['price' => 1500, 'code' => 'GM']);

    $this->post(route('register.store'), registrationData($plan, ['photo' => UploadedFile::fake()->image('me.jpg')]))
        ->assertRedirect('https://sandbox.paystation.com.bd/checkout/xyz');

    $user = User::query()->where('email', 'nusrat@example.com')->sole();
    $membership = $user->latestMembership;

    $this->assertGuest();

    expect($user->password)->toBeNull()
        ->and($user->member_no)->toBeNull()
        ->and($membership->status)->toBe(MembershipStatus::PendingPayment)
        ->and($membership->amount)->toBe(1500)
        ->and(Payment::query()->sole()->amount)->toBe(1500)
        ->and($user->profile->batch)->toBe('2002')
        ->and($user->profile->address)->toBe('House 12, Road 4, Rajshahi')
        ->and($user->profile->sector)->toBeNull();

    Storage::disk('public')->assertExists($user->profile->photo_path);

    Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/initiate-payment')
        && $request['reference'] === 'Membership #'.$membership->id
        && str_starts_with($request['invoice_number'], 'MEM'));
});

test('email is optional', function () {
    fakeRegistrationGateway();
    $plan = MembershipPlan::factory()->create();

    $this->post(route('register.store'), registrationData($plan, ['email' => '']))
        ->assertSessionHasNoErrors();

    expect(User::query()->sole()->email)->toBeNull();
});

test('the plan price is copied at registration so later price changes do not affect it', function () {
    fakeRegistrationGateway();
    $plan = MembershipPlan::factory()->create(['price' => 5000]);

    $this->post(route('register.store'), registrationData($plan));
    $plan->update(['price' => 6000]);

    expect(User::query()->sole()->latestMembership->amount)->toBe(5000);
});

test('a returning applicant can follow their application and pay from the signed status page', function () {
    fakeRegistrationGateway();
    $membership = Membership::factory()->create(['amount' => 1500]);
    MemberProfile::factory()->for($membership->user)->create();
    $membership->user->forceFill(['password' => null])->save();

    $this->get(URL::signedRoute('memberships.status', $membership))
        ->assertOk()
        ->assertSee('Pay BDT 1,500 with PayStation');

    $this->post(URL::signedRoute('memberships.status.pay', $membership))
        ->assertRedirect('https://sandbox.paystation.com.bd/checkout/xyz');

    $this->get(route('memberships.status', $membership))->assertForbidden();
});

test('registration rejects a plan that is closed or renewal only', function (array $state) {
    $plan = MembershipPlan::factory()->create($state);

    $this->post(route('register.store'), registrationData($plan))
        ->assertSessionHasErrors('membership_plan_id');
})->with([
    'closed' => [['is_active' => false]],
    'renewal only' => [['is_renewal' => true]],
]);

test('registration validates degree, passing year and mobile number', function () {
    $plan = MembershipPlan::factory()->create();

    $this->post(route('register.store'), registrationData($plan, ['degree' => 'current_student', 'passing_year' => '1950', 'phone' => 'abc']))
        ->assertSessionHasErrors(['degree', 'passing_year', 'phone']);

    expect(User::query()->count())->toBe(0);
});

test('a mobile number can only be registered once', function () {
    $plan = MembershipPlan::factory()->create();
    MemberProfile::factory()->create(['phone' => '01712345678']);

    $this->post(route('register.store'), registrationData($plan))
        ->assertSessionHasErrors('phone');
});

/**
 * A registration whose applicant left without paying.
 */
function unpaidRegistration(array $profile = [], array $user = [], array $membership = []): Membership
{
    $membership = Membership::factory()->create(['amount' => 1500, ...$membership]);
    $membership->user->forceFill(['password' => null, 'email' => 'nusrat@example.com', ...$user])->save();
    MemberProfile::factory()->for($membership->user)->create(['phone' => '01712345678', ...$profile]);

    return $membership;
}

function fakeGatewayWithEarlierPayment(string $trxStatus): void
{
    Http::fake([
        'sandbox.paystation.com.bd/transaction-status' => Http::response(['status_code' => '200', 'data' => ['trx_status' => $trxStatus, 'trx_id' => 'TRX9', 'payment_amount' => '1500']]),
        'sandbox.paystation.com.bd/initiate-payment' => Http::response(['status_code' => '200', 'payment_url' => 'https://sandbox.paystation.com.bd/checkout/again']),
    ]);
}

test('someone who left without paying can register again and pay', function (array $profile, array $user) {
    Storage::fake('public');
    Storage::disk('public')->put('profile-photos/old.jpg', 'old');
    fakeGatewayWithEarlierPayment('processing');
    $membership = unpaidRegistration(['photo_path' => 'profile-photos/old.jpg', ...$profile], $user);
    Payment::factory()->forPayable($membership)->create();
    $newPlan = MembershipPlan::factory()->create(['price' => 5000]);

    $this->post(route('register.store'), registrationData($newPlan, ['photo' => UploadedFile::fake()->image('new.jpg')]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('https://sandbox.paystation.com.bd/checkout/again');

    $applicant = User::query()->sole();
    $updated = Membership::query()->sole();

    expect($applicant->name)->toBe('Nusrat Jahan')
        ->and($applicant->email)->toBe('nusrat@example.com')
        ->and($applicant->profile->phone)->toBe('01712345678')
        ->and($updated->id)->toBe($membership->id)
        ->and($updated->membership_plan_id)->toBe($newPlan->id)
        ->and($updated->amount)->toBe(5000)
        ->and(Payment::query()->latest('id')->first()->amount)->toBe(5000);

    Storage::disk('public')->assertMissing('profile-photos/old.jpg');
    Storage::disk('public')->assertExists($applicant->profile->photo_path);
})->with([
    'same mobile number and email' => [[], []],
    'same mobile number, other email' => [[], ['email' => 'old@example.com']],
    'same email, other mobile number' => [['phone' => '01800000000'], []],
]);

test('registering again after an unnoticed payment activates the membership instead of charging twice', function () {
    Notification::fake();
    fakeGatewayWithEarlierPayment('success');
    $membership = unpaidRegistration();
    $payment = Payment::factory()->forPayable($membership)->create();

    $this->post(route('register.store'), registrationData(MembershipPlan::factory()->create(), ['name' => 'Someone Else']))
        ->assertSessionHasErrors(['phone' => 'Your earlier payment was received and your membership is active. Log in with the member ID and password we sent you by SMS.']);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($membership->fresh()->status)->toBe(MembershipStatus::Active)
        ->and($membership->user->fresh()->name)->not->toBe('Someone Else');

    Notification::assertSentTo($membership->user, MemberLoginDetails::class);
    Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/initiate-payment'));
});

test('an applicant whose payment did not cover the fee is not charged again', function () {
    $membership = unpaidRegistration();
    Payment::factory()->forPayable($membership)->paid()->create(['amount' => 500]);

    $this->post(route('register.store'), registrationData(MembershipPlan::factory()->create()))
        ->assertSessionHasErrors(['phone' => 'We have already received a payment for this registration. Please contact the committee to complete it.']);
});

test('a registration that is no longer just unpaid cannot be registered again', function (MembershipStatus $status) {
    $membership = unpaidRegistration(membership: ['status' => $status]);

    $this->post(route('register.store'), registrationData(MembershipPlan::factory()->create()))
        ->assertSessionHasErrors(['phone', 'email']);

    expect($membership->user->fresh()->name)->toBe($membership->user->name);
})->with([
    MembershipStatus::PendingVerification,
    MembershipStatus::Active,
    MembershipStatus::Rejected,
    MembershipStatus::Expired,
]);

test('an unpaid registration cannot take over the email of another person', function () {
    $membership = unpaidRegistration(user: ['email' => 'mine@example.com']);
    User::factory()->create(['email' => 'nusrat@example.com']);

    $this->post(route('register.store'), registrationData(MembershipPlan::factory()->create()))
        ->assertSessionHasErrors('email');

    expect($membership->user->fresh()->email)->toBe('mine@example.com');
});

test('approving a new member issues a member number and sends the login details', function () {
    Notification::fake();
    $plan = MembershipPlan::factory()->create(['code' => 'LM', 'duration_months' => null]);
    $membership = Membership::factory()->for($plan, 'plan')->pendingVerification()->create();
    $membership->user->forceFill(['password' => null])->save();
    MemberProfile::factory()->for($membership->user)->create(['batch' => '2012']);
    User::factory()->create(['member_no' => 'LM-0001-2012']);
    User::factory()->create(['member_no' => 'GM-0007-1998']);
    User::factory()->create(['member_no' => 'LM2012045']);

    $membership->approve(User::factory()->create(['is_admin' => true]));

    $user = $membership->user->fresh();

    expect($user->member_no)->toBe('LM-0002-2012')
        ->and($user->password)->not->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue();

    Notification::assertSentTo($user, MemberLoginDetails::class, function (MemberLoginDetails $notification, array $channels) use ($user): bool {
        $this->post(route('login'), ['login' => 'lm-0002-2012', 'password' => $notification->password]);
        $this->assertAuthenticatedAs($user);

        return $notification->memberNumber === 'LM-0002-2012' && in_array('mail', $channels, true);
    });
});

test('members without a password cannot log in', function () {
    $user = User::factory()->create(['member_no' => 'GM2005001']);
    $user->forceFill(['password' => null])->save();

    $this->post(route('login'), ['login' => 'GM2005001', 'password' => ''])->assertSessionHasErrors();

    $this->assertGuest();
});

test('each membership category has its own serial, whatever the passing year', function (string $code, string $expected) {
    Notification::fake();
    User::factory()->create(['member_no' => 'GM-0007-1998']);
    $plan = MembershipPlan::factory()->create(['code' => $code]);
    $membership = Membership::factory()->for($plan, 'plan')->pendingVerification()->create();
    MemberProfile::factory()->for($membership->user)->create(['batch' => '2020']);

    $membership->approve(User::factory()->create(['is_admin' => true]));

    expect($membership->user->fresh()->member_no)->toBe($expected);
})->with([
    'first of its category' => ['YM', 'YM-0001-2020'],
    'continues its category' => ['GM', 'GM-0008-2020'],
]);

test('a free membership is active straight away and the login details are sent', function () {
    Notification::fake();
    $plan = MembershipPlan::factory()->free()->create(['code' => 'SA']);

    $this->post(route('register.store'), registrationData($plan))->assertRedirect();

    $user = User::query()->where('email', 'nusrat@example.com')->sole();

    expect($user->latestMembership->status)->toBe(MembershipStatus::Active)
        ->and($user->member_no)->toBe('SA-0001-2002')
        ->and(Payment::query()->exists())->toBeFalse();

    Notification::assertSentTo($user, MemberLoginDetails::class);
});
