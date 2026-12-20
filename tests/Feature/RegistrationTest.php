<?php

use App\Enums\MembershipStatus;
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

    expect($user->member_no)->toBe('LM-0008-2012')
        ->and($user->password)->not->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue();

    Notification::assertSentTo($user, MemberLoginDetails::class, function (MemberLoginDetails $notification, array $channels) use ($user): bool {
        $this->post(route('login'), ['login' => 'lm-0008-2012', 'password' => $notification->password]);
        $this->assertAuthenticatedAs($user);

        return $notification->memberNumber === 'LM-0008-2012' && in_array('mail', $channels, true);
    });
});

test('members without a password cannot log in', function () {
    $user = User::factory()->create(['member_no' => 'GM2005001']);
    $user->forceFill(['password' => null])->save();

    $this->post(route('login'), ['login' => 'GM2005001', 'password' => ''])->assertSessionHasErrors();

    $this->assertGuest();
});

test('the first member gets serial 0001, whatever the type or passing year', function () {
    Notification::fake();
    $plan = MembershipPlan::factory()->create(['code' => 'YM']);
    $membership = Membership::factory()->for($plan, 'plan')->pendingVerification()->create();
    MemberProfile::factory()->for($membership->user)->create(['batch' => '2020']);

    $membership->approve(User::factory()->create(['is_admin' => true]));

    expect($membership->user->fresh()->member_no)->toBe('YM-0001-2020');
});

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
