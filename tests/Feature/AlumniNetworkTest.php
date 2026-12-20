<?php

use App\Enums\MembershipStatus;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\User;
use Livewire\Livewire;

function networkMember(string $name, string $code, string $batch, array $profile = [], array $user = []): MemberProfile
{
    $plan = MembershipPlan::query()->firstWhere('code', $code) ?? MembershipPlan::factory()->create(['code' => $code]);
    $member = User::factory()->create(['name' => $name, ...$user]);
    Membership::factory()->for($member)->for($plan, 'plan')->active()->create();

    return MemberProfile::factory()->for($member)->create(['batch' => $batch, 'show_in_directory' => true, ...$profile]);
}

test('the home page shows the alumni directory instead of member benefits', function () {
    networkMember('Latifur Rahman', 'LM', '1990', ['position' => 'Professor', 'organization' => 'Rajshahi University'], ['member_no' => 'LM1990001']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Alumni Directory', false)
        ->assertDontSee('Your network works for you')
        ->assertSeeInOrder(['Passing Year', 'Profession', 'Workplace', 'Membership', 'Latifur Rahman', '1990', 'Professor', 'Rajshahi University', 'Lifetime', 'View Profile'])
        ->assertDontSee('LM1990001');
});

test('email is never shown; the address is shown only to members in the profile modal', function () {
    $profile = networkMember('Ahsan Ali', 'GM', '1981', ['address' => 'House 47, Road 5, Nikunjo'], ['email' => 'ahsan@example.com']);

    Livewire::test('alumni-network')
        ->assertSee('Ahsan Ali')
        ->assertDontSee('ahsan@example.com')
        ->assertDontSee('House 47')
        ->call('showProfile', $profile->id)
        ->assertDontSee('ahsan@example.com');

    $viewer = User::factory()->create();
    Membership::factory()->for($viewer)->active()->create();

    Livewire::actingAs($viewer)->test('alumni-network')
        ->assertDontSee('ahsan@example.com')
        ->assertDontSee('House 47')
        ->call('showProfile', $profile->id)
        ->assertDontSee('ahsan@example.com')
        ->assertSee('House 47');
});

test('only current members who chose to be listed appear', function () {
    networkMember('Listed Member', 'GM', '2001');
    networkMember('Hidden Member', 'GM', '2001', ['show_in_directory' => false]);
    $expired = networkMember('Expired Member', 'GM', '2001');
    $expired->user->memberships()->update(['status' => MembershipStatus::Expired]);

    Livewire::test('alumni-network')
        ->assertSee('Listed Member')
        ->assertDontSee('Hidden Member')
        ->assertDontSee('Expired Member');
});

test('alumni can be filtered by name, passing year and membership type', function () {
    networkMember('Mukti Mahmud', 'LM', '1995', ['organization' => 'Chatmohar College']);
    networkMember('Latifur Rahman', 'LM', '1990');
    networkMember('Salma Begum', 'GM', '1995');

    Livewire::test('alumni-network')
        ->set('search', 'chatmohar')
        ->call('applyFilters')
        ->assertSee('Mukti Mahmud')
        ->assertDontSee('Latifur Rahman')
        ->assertDontSee('Salma Begum')
        ->call('resetFilters')
        ->set('year', '1995')
        ->call('applyFilters')
        ->assertSee('Mukti Mahmud')
        ->assertSee('Salma Begum')
        ->assertDontSee('Latifur Rahman')
        ->set('type', 'general')
        ->call('applyFilters')
        ->assertSee('Salma Begum')
        ->assertDontSee('Mukti Mahmud');
});

test('the profile page shows a listed member and hides unlisted ones', function () {
    $listed = networkMember('Latifur Rahman', 'LM', '1990', ['address' => 'Geography Department'], ['member_no' => 'LM1990001']);
    $hidden = networkMember('Hidden Member', 'GM', '2001', ['show_in_directory' => false]);

    $this->get(route('alumni.show', $listed))
        ->assertOk()
        ->assertSee('Latifur Rahman')
        ->assertSee('LM1990001')
        ->assertDontSee('Geography Department')
        ->assertSee('Contact details are visible to members.');

    $this->get(route('alumni.show', $hidden))->assertNotFound();
});

test('view profile opens the member in a modal and closes again', function () {
    $listed = networkMember('Latifur Rahman', 'LM', '1990', ['organization' => 'Rajshahi University', 'address' => 'Geography Department'], ['member_no' => 'LM1990001']);

    Livewire::test('alumni-network')
        ->assertDontSee('role="dialog"', false)
        ->assertDontSee('LM1990001')
        ->assertSee('wire:click.prevent="showProfile('.$listed->id.')"', false)
        ->call('showProfile', $listed->id)
        ->assertSee('role="dialog"', false)
        ->assertSeeInOrder(['Membership ID', 'LM1990001'])
        ->assertSee('id="alumni-modal-name"', false)
        ->assertSee('Contact details are visible to members.')
        ->assertDontSee('Geography Department')
        ->call('closeProfile')
        ->assertDontSee('role="dialog"', false);
});

test('the modal shows contact details to members and never opens for unlisted profiles', function () {
    $listed = networkMember('Latifur Rahman', 'LM', '1990', ['address' => 'Geography Department']);
    $hidden = networkMember('Hidden Member', 'GM', '2001', ['show_in_directory' => false]);
    $viewer = User::factory()->create();
    Membership::factory()->for($viewer)->active()->create();

    Livewire::actingAs($viewer)->test('alumni-network')
        ->call('showProfile', $listed->id)
        ->assertSee('Geography Department')
        ->call('showProfile', $hidden->id)
        ->assertDontSee('role="dialog"', false)
        ->assertDontSee('Hidden Member');
});

test('the passing year is picked from a list with a search box at the top', function () {
    networkMember('Mukti Mahmud', 'LM', '1995');
    networkMember('Latifur Rahman', 'LM', '1990');

    Livewire::test('alumni-network')
        ->assertSeeHtml('role="listbox"')
        ->assertSeeHtml('placeholder="Type a year..."')
        ->assertSeeHtml('id="alumni-year-option-1995"')
        ->set('year', '1990')
        ->call('applyFilters')
        ->assertSee('Latifur Rahman')
        ->assertDontSee('Mukti Mahmud')
        ->set('year', '1980')
        ->call('applyFilters')
        ->assertSee('No alumni match your filters.');
});
