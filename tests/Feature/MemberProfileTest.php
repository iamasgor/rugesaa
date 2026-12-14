<?php

use App\Enums\Degree;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function profileUpdate(array $overrides = []): array
{
    return array_merge([
        'name' => 'Nusrat Jahan',
        'batch' => '2009',
        'degree' => 'ms',
        'phone' => '+8801712345678',
        'position' => 'Senior GIS Analyst',
        'organization' => 'CEGIS',
        'hall' => 'Shahid Ziaur Rahman Hall',
        'show_in_directory' => '0',
        'mentor_opt_in' => '1',
        'newsletter_opt_in' => '0',
    ], $overrides);
}

test('members can update their work details and privacy settings', function () {
    $profile = MemberProfile::factory()->create(['show_in_directory' => true]);

    $this->actingAs($profile->user)
        ->put(route('profile.update'), profileUpdate())
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('profile_saved');

    $profile->refresh();

    expect($profile->position)->toBe('Senior GIS Analyst')
        ->and($profile->organization)->toBe('CEGIS')
        ->and($profile->show_in_directory)->toBeFalse()
        ->and($profile->mentor_opt_in)->toBeTrue();
});

test('members can correct their name, passing year and degree', function () {
    $profile = MemberProfile::factory()->create(['batch' => '2008', 'degree' => Degree::BscHons]);

    $this->actingAs($profile->user)
        ->put(route('profile.update'), profileUpdate(['name' => 'Nusrat Jahan Mitu', 'batch' => '2010', 'degree' => 'phd']))
        ->assertSessionHasNoErrors();

    expect($profile->fresh())
        ->batch->toBe('2010')
        ->degree->toBe(Degree::Phd)
        ->and($profile->user->fresh()->name)->toBe('Nusrat Jahan Mitu');
});

test('a saved older batch and the current-student degree can be kept', function () {
    $profile = MemberProfile::factory()->create(['batch' => '1999-00', 'degree' => Degree::CurrentStudent]);

    $this->actingAs($profile->user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee(['value="1999-00"', 'Currently a student'], false);

    $this->actingAs($profile->user)
        ->put(route('profile.update'), profileUpdate(['batch' => '1999-00', 'degree' => 'current_student']))
        ->assertSessionHasNoErrors();

    expect($profile->fresh())
        ->batch->toBe('1999-00')
        ->degree->toBe(Degree::CurrentStudent);
});

test('the passing year and degree must come from the lists', function () {
    $profile = MemberProfile::factory()->create(['batch' => '2008']);

    $this->actingAs($profile->user)
        ->put(route('profile.update'), profileUpdate(['batch' => '1900', 'degree' => 'diploma', 'name' => '']))
        ->assertSessionHasErrors(['batch', 'degree', 'name']);

    expect($profile->fresh()->batch)->toBe('2008');
});

test('a new photo replaces and deletes the old one', function () {
    Storage::fake('public');
    $old = UploadedFile::fake()->image('old.jpg')->store('profile-photos', 'public');
    $profile = MemberProfile::factory()->create(['photo_path' => $old]);

    $this->actingAs($profile->user)
        ->put(route('profile.update'), profileUpdate(['photo' => UploadedFile::fake()->image('new.jpg')]));

    $profile->refresh();

    expect($profile->photo_path)->not->toBe($old);
    Storage::disk('public')->assertExists($profile->photo_path);
    Storage::disk('public')->assertMissing($old);
});

test('members can remove their photo', function () {
    Storage::fake('public');
    $old = UploadedFile::fake()->image('old.jpg')->store('profile-photos', 'public');
    $profile = MemberProfile::factory()->create(['photo_path' => $old]);

    $this->actingAs($profile->user)
        ->put(route('profile.update'), profileUpdate(['remove_photo' => '1']));

    expect($profile->fresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($old);
});

test('the profile page has editable name, passing year and degree but no removed fields', function () {
    $profile = MemberProfile::factory()->create();

    $this->actingAs($profile->user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee(['name="name"', 'name="batch"', 'name="degree"'], false)
        ->assertDontSee(['name="student_id"', 'name="sector"', 'name="location"', 'name="specialization"'], false);
});

test('accounts without a profile are sent back to the portal', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('profile.edit'))
        ->assertRedirect(route('portal'));
});

test('members cannot rename themselves through fortify', function () {
    $user = User::factory()->create(['name' => 'Original Name']);

    $this->actingAs($user)
        ->put('/user/profile-information', ['name' => 'Changed', 'email' => $user->email])
        ->assertNotFound();
});
