<?php

use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\User;
use Livewire\Livewire;

/**
 * Create a member with an active membership and a directory profile.
 *
 * @param  array<string, mixed>  $profile
 */
function activeMember(string $name, array $profile = []): User
{
    $user = User::factory()->create(['name' => $name]);
    Membership::factory()->active()->for($user)->create();
    MemberProfile::factory()->for($user)->create(array_merge(['show_in_directory' => true], $profile));

    return $user;
}

test('active members can open the directory', function () {
    $this->actingAs(activeMember('Nusrat Jahan'))
        ->get(route('directory'))
        ->assertOk()
        ->assertSee('Alumni directory')
        ->assertSee('Nusrat Jahan');
});

test('members awaiting verification are sent back to the portal', function () {
    $membership = Membership::factory()->pendingVerification()->create();

    $this->actingAs($membership->user)
        ->get(route('directory'))
        ->assertRedirect(route('portal'))
        ->assertSessionHas('error');
});

test('admins can open the directory without a membership', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('directory'))
        ->assertOk();
});

test('guests must log in to see the directory', function () {
    $this->get(route('directory'))->assertRedirect(route('login'));
});

test('only active members who opted in are listed', function () {
    $viewer = activeMember('Viewer Member');
    activeMember('Listed Member');
    activeMember('Hidden Member', ['show_in_directory' => false]);

    $pending = User::factory()->create(['name' => 'Pending Member']);
    Membership::factory()->pendingVerification()->for($pending)->create();
    MemberProfile::factory()->for($pending)->create();

    $this->actingAs($viewer)
        ->get(route('directory'))
        ->assertSee('Listed Member')
        ->assertDontSee('Hidden Member')
        ->assertDontSee('Pending Member');
});

test('the directory uses the same table, filters and profile modal as the home page', function () {
    activeMember('Tasnim Chowdhury', ['position' => 'Hydrologist', 'organization' => 'CEGIS']);

    $this->actingAs(activeMember('Viewer Member'))
        ->get(route('directory'))
        ->assertOk()
        ->assertSee(['Select Passing Year', 'All Membership Types'])
        ->assertSeeInOrder(['Passing Year', 'Profession', 'Workplace', 'Membership', 'Tasnim Chowdhury', 'Hydrologist', 'CEGIS', 'View Profile']);
});

test('the directory never shows mobile numbers, emails or the address, even to members', function () {
    $other = activeMember('Other Member', ['phone' => '+8801711000222', 'address' => 'House 9, Road 2']);

    $this->actingAs(activeMember('Viewer Member'))
        ->get(route('directory'))
        ->assertSee('Other Member')
        ->assertDontSee('+8801711000222')
        ->assertDontSee($other->email)
        ->assertDontSee('House 9, Road 2');
});

test('the home page never shows mobile numbers, even to members', function () {
    activeMember('Other Member', ['phone' => '+8801711000222']);

    $this->actingAs(activeMember('Viewer Member'))
        ->get(route('home'))
        ->assertSee('Other Member')
        ->assertDontSee('+8801711000222');
});

test('members cannot find alumni by email', function () {
    $this->actingAs(activeMember('Viewer Member'));
    activeMember('Other Member')->forceFill(['email' => 'other.member@example.com'])->save();

    Livewire::test('alumni-network')
        ->set('search', 'other.member@example.com')
        ->call('applyFilters')
        ->assertDontSee('Other Member');
});

test('the home page search box carries the keyword into the directory', function () {
    $this->actingAs(activeMember('Viewer Member'));
    activeMember('Tasnim Chowdhury');
    activeMember('Rakib Hasan');

    $this->get(route('directory', ['search' => 'Tasnim']))
        ->assertOk()
        ->assertSee('Tasnim Chowdhury')
        ->assertDontSee('Rakib Hasan');
});
