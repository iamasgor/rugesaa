<?php

use App\Enums\Degree;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\MemberLoginDetails;
use App\Notifications\MembershipPaymentLink;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

/**
 * @return array<string, mixed>
 */
function memberFormData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Rahima Khatun',
        'email' => 'rahima@example.com',
        'phone' => '01712345678',
        'address' => 'Kazla, Rajshahi',
        'degree' => Degree::BscHons->value,
        'passing_year' => '2006',
        'position' => 'Lecturer',
        'organization' => 'Rajshahi College',
    ], $overrides);
}

test('the members list shows members but not admins', function () {
    $member = User::factory()->create();
    MemberProfile::factory()->for($member)->create();

    Livewire::test(ListMembers::class)
        ->assertCanSeeTableRecords([$member])
        ->assertCanNotSeeTableRecords([$this->admin]);
});

test('the create form has the same fields as the public registration form', function () {
    MembershipPlan::factory()->create(['name' => 'General member']);
    MembershipPlan::factory()->create(['name' => 'Renewal plan', 'is_renewal' => true]);

    Livewire::test(CreateMember::class)
        ->assertSeeInOrder(['Membership Registration', 'General member', 'Personal Information', 'Full Name', 'Email Address', 'Mobile Number', 'Current / Permanent Address', 'Profile Photo', 'Academic &amp; Professional Details', 'Degree Earned', 'Passing Year', 'Current Profession / Designation (Optional)', 'Current Organization / Workplace'], false)
        ->assertDontSee('Renewal plan')
        ->assertDontSee('Confirm password');
});

test('an admin enters a member whose membership is activated and who gets login details', function () {
    Notification::fake();
    $this->travelTo('2026-01-01 10:00');
    $plan = MembershipPlan::factory()->create(['duration_months' => 12]);

    Livewire::test(CreateMember::class)
        ->fillForm(memberFormData(['membership_plan_id' => $plan->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    $member = User::query()->where('email', 'rahima@example.com')->sole();

    expect($member->hasVerifiedEmail())->toBeTrue()
        ->and($member->is_admin)->toBeFalse()
        ->and($member->password)->not->toBeNull()
        ->and($member->member_no)->not->toBeNull()
        ->and($member->profile->phone)->toBe('01712345678')
        ->and($member->profile->batch)->toBe('2006')
        ->and($member->profile->organization)->toBe('Rajshahi College')
        ->and($member->isActiveMember())->toBeTrue()
        ->and($member->currentMembership->verified_by)->toBe($this->admin->id)
        ->and($member->currentMembership->status)->toBe(MembershipStatus::Active)
        ->and($member->currentMembership->expires_at->toDateString())->toBe('2027-01-01');

    Notification::assertSentTo($member, MemberLoginDetails::class);
});

test('the send login details box is ticked by default, just above the create button', function () {
    Livewire::test(CreateMember::class)
        ->assertFormSet(['send_login_details' => true])
        ->assertSeeInOrder(['Current Organization / Workplace', 'Send login details', 'Create'], false);
});

test('an admin can create a member without sending login details', function () {
    Notification::fake();
    $plan = MembershipPlan::factory()->create();

    Livewire::test(CreateMember::class)
        ->fillForm(memberFormData(['membership_plan_id' => $plan->id, 'send_login_details' => false]))
        ->call('create')
        ->assertHasNoFormErrors();

    $member = User::query()->where('email', 'rahima@example.com')->sole();

    expect($member->isActiveMember())->toBeTrue()
        ->and($member->member_no)->not->toBeNull()
        ->and($member->password)->toBeNull();

    Notification::assertNotSentTo($member, MemberLoginDetails::class);
});

test('member entry requires a membership category, a unique email and a unique mobile number', function () {
    $taken = User::factory()->create(['email' => 'taken@example.com']);
    MemberProfile::factory()->for($taken)->create(['phone' => '01799999999']);

    Livewire::test(CreateMember::class)
        ->fillForm(memberFormData(['email' => 'taken@example.com', 'phone' => '01799999999']))
        ->call('create')
        ->assertHasFormErrors(['membership_plan_id' => 'required', 'email' => 'unique', 'phone' => 'unique']);
});

test('an admin updates a member with the same fields as the create form', function () {
    $member = User::factory()->create(['name' => 'Old Name']);
    MemberProfile::factory()->for($member)->create(['batch' => '1999-00', 'degree' => Degree::BscHons, 'phone' => '01711000001']);

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->assertSee(['Personal Information', 'Academic & Professional Details', 'Degree Earned', 'Passing Year'])
        ->assertFormSet(['profile.batch' => '1999-00'])
        ->fillForm([
            'name' => 'Karim Uddin',
            'profile.phone' => '01811000002',
            'profile.address' => 'Rajshahi',
            'profile.degree' => Degree::Ms->value,
            'profile.batch' => '2001',
            'profile.organization' => 'BUET',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($member->fresh())->name->toBe('Karim Uddin')
        ->and($member->profile->fresh())
        ->phone->toBe('01811000002')
        ->address->toBe('Rajshahi')
        ->degree->toBe(Degree::Ms)
        ->batch->toBe('2001')
        ->organization->toBe('BUET');
});

test('editing a member keeps their own mobile number but rejects another member\'s', function () {
    MemberProfile::factory()->create(['phone' => '01799999999']);
    $member = User::factory()->create();
    MemberProfile::factory()->for($member)->create(['phone' => '01711000001', 'batch' => '2001']);

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['profile.phone' => '01799999999'])
        ->call('save')
        ->assertHasFormErrors(['profile.phone' => 'unique']);
});

test('an admin changes a member ID, which the member then logs in with', function () {
    $member = User::factory()->create(['member_no' => 'GM2012001', 'password' => 'secret']);
    MemberProfile::factory()->for($member)->create();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->assertFormSet(['member_no' => 'GM2012001'])
        ->fillForm(['member_no' => ' lm2012005 '])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($member->fresh()->member_no)->toBe('LM2012005');

    auth()->logout();

    $this->post(route('login'), ['login' => 'lm2012005', 'password' => 'secret'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($member->fresh());
});

test('a member ID must be unique, well formed and cannot be cleared once issued', function () {
    User::factory()->create(['member_no' => 'GM2012002']);
    $member = User::factory()->create(['member_no' => 'GM2012001']);
    MemberProfile::factory()->for($member)->create();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->fillForm(['member_no' => 'gm2012002'])
        ->call('save')
        ->assertHasFormErrors(['member_no' => 'unique'])
        ->fillForm(['member_no' => 'GM 2012/1'])
        ->call('save')
        ->assertHasFormErrors(['member_no' => 'regex'])
        ->fillForm(['member_no' => ''])
        ->call('save')
        ->assertHasFormErrors(['member_no' => 'required']);

    expect($member->fresh()->member_no)->toBe('GM2012001');
});

test('an admin resets a member password', function () {
    $member = User::factory()->create();
    MemberProfile::factory()->for($member)->create();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->callAction('setPassword', [
            'password' => 'brand-New-Pass-9',
            'password_confirmation' => 'brand-New-Pass-9',
        ])
        ->assertHasNoActionErrors();

    expect(Hash::check('brand-New-Pass-9', $member->fresh()->password))->toBeTrue();
});

test('an admin emails a member a password reset link', function () {
    Notification::fake();
    $member = User::factory()->create();
    MemberProfile::factory()->for($member)->create();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->callAction('sendResetLink');

    Notification::assertSentTo($member, ResetPassword::class);
});

test('admin accounts cannot be edited as members', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->get('/admin/members/'.$otherAdmin->getRouteKey().'/edit')->assertNotFound();
});

test('an admin emails a new payment link to a member whose payment failed', function () {
    Notification::fake();
    $membership = Membership::factory()->create(['amount' => 2000]);
    MemberProfile::factory()->for($membership->user)->create();
    Payment::factory()->forPayable($membership)->create(['status' => PaymentStatus::Failed]);

    Livewire::test(ListMembers::class)
        ->assertActionVisible(TestAction::make('sendPaymentLink')->table($membership->user))
        ->callAction(TestAction::make('sendPaymentLink')->table($membership->user))
        ->assertHasNoActionErrors();

    Notification::assertSentTo($membership->user, MembershipPaymentLink::class, function (MembershipPaymentLink $notification) use ($membership): bool {
        $mail = $notification->toMail($membership->user);

        return $notification->membership->is($membership)
            && $mail->actionUrl === $membership->paymentLinkUrl()
            && in_array('Amount due: BDT 2,000', $mail->introLines, true);
    });
});

test('the payment link leads a new member to the page where they can pay again', function () {
    $membership = Membership::factory()->create();

    $this->post(route('logout'));

    $this->get($membership->paymentLinkUrl())->assertOk();
});

test('the payment link option shows only when an unpaid membership had an unsuccessful payment', function () {
    $paid = Membership::factory()->active()->create();
    Payment::factory()->forPayable($paid)->paid()->create();

    $notTried = Membership::factory()->create();

    $noEmail = Membership::factory()->for(User::factory()->state(['email' => null]))->create();
    Payment::factory()->forPayable($noEmail)->create(['status' => PaymentStatus::Cancelled]);

    $failedThenPaid = Membership::factory()->active()->create();
    Payment::factory()->forPayable($failedThenPaid)->create(['status' => PaymentStatus::Failed]);

    foreach ([$paid, $notTried, $noEmail, $failedThenPaid] as $membership) {
        MemberProfile::factory()->for($membership->user)->create();
    }

    $list = Livewire::test(ListMembers::class);

    foreach ([$paid, $notTried, $noEmail, $failedThenPaid] as $membership) {
        $list->assertActionHidden(TestAction::make('sendPaymentLink')->table($membership->user));
    }
});

test('admins filter the members list by passing year', function () {
    $from2012 = MemberProfile::factory()->create(['batch' => '2012-13'])->user;
    $from1998 = MemberProfile::factory()->create(['batch' => '1998'])->user;

    Livewire::test(ListMembers::class)
        ->filterTable('passing_year', '2012')
        ->assertCanSeeTableRecords([$from2012])
        ->assertCanNotSeeTableRecords([$from1998])
        ->resetTableFilters()
        ->assertCanSeeTableRecords([$from2012, $from1998]);
});
