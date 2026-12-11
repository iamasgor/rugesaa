<?php

use App\Enums\MembershipStatus;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Services\AlumniStatistics;

function statisticsMember(MembershipPlan $plan, string $batch, MembershipStatus $status = MembershipStatus::Active): Membership
{
    $membership = Membership::factory()->for($plan, 'plan')->create(['status' => $status]);
    MemberProfile::factory()->for($membership->user)->create(['batch' => $batch]);

    return $membership;
}

beforeEach(function () {
    $this->general = MembershipPlan::factory()->create(['code' => 'GM']);
    $this->life = MembershipPlan::factory()->lifetime()->create(['code' => 'LM']);
    $this->youth = MembershipPlan::factory()->create(['code' => 'YM']);
});

test('members are counted by category and passing year', function () {
    statisticsMember($this->general, '2012');
    statisticsMember($this->life, '2012');
    statisticsMember($this->life, '2012', MembershipStatus::PendingVerification);
    statisticsMember($this->youth, '2020');
    statisticsMember($this->life, '2008-09');

    expect(app(AlumniStatistics::class)->overview())->toBe([
        'totals' => ['general' => 1, 'life' => 3, 'youth' => 1],
        'years' => [
            ['year' => 2020, 'general' => 0, 'life' => 0, 'youth' => 1, 'total' => 1],
            ['year' => 2012, 'general' => 1, 'life' => 2, 'youth' => 0, 'total' => 3],
            ['year' => 2008, 'general' => 0, 'life' => 1, 'youth' => 0, 'total' => 1],
        ],
    ]);
});

test('unpaid, rejected and expired memberships are not counted', function () {
    statisticsMember($this->general, '2012', MembershipStatus::PendingPayment);
    statisticsMember($this->general, '2012', MembershipStatus::Rejected);
    statisticsMember($this->general, '2012', MembershipStatus::Expired);

    expect(app(AlumniStatistics::class)->overview()['totals'])->toBe(['general' => 0, 'life' => 0, 'youth' => 0]);
});

test('a member who renewed counts once, in their newest category', function () {
    $membership = statisticsMember($this->general, '2012');
    Membership::factory()->for($membership->user)->for($this->life, 'plan')->create(['status' => MembershipStatus::Active]);

    expect(app(AlumniStatistics::class)->overview()['totals'])->toBe(['general' => 0, 'life' => 1, 'youth' => 0]);
});

test('the home page shows the alumni statistics below the member benefits', function () {
    statisticsMember($this->general, '2012');
    statisticsMember($this->general, '2012');
    statisticsMember($this->life, '2005');

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['id="network-title"', 'Alumni Statistics', 'Passing Year-wise Alumni Registration Overview'], false)
        ->assertSeeInOrder(['Total General Member', '2', 'Total Life Member', '1', 'Total Youth Member', '0'])
        ->assertSee('Life and General members by passing year')
        ->assertDontSee('Registered members by passing year')
        ->assertSeeInOrder(['<th scope="row">2005</th><td>1</td><td>0</td>', '<th scope="row">2012</th><td>0</td><td>2</td>'], false);
});

test('years with only youth members are left out of the chart', function () {
    statisticsMember($this->youth, '2021');

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Life and General members by passing year');
});
