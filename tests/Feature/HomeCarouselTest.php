<?php

use App\Enums\SitePage;
use App\Filament\Pages\SitePages\EditHomePage;
use App\Models\PageContent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('the home page shows the default slides before anything is saved', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-hero-carousel', false)
        ->assertSeeInOrder(['Knowledge Without Boundaries', 'Reunions That Bring Us Back', 'Mentor the Next Cohort'])
        ->assertSee(asset('images/department.jpg'));
});

test('an admin adds, edits and reorders slides with an uploaded photo', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditHomePage::class)
        ->fillForm([
            'carousel.slides' => [
                ['image' => [UploadedFile::fake()->image('field-trip.jpg', 1200, 900)], 'eyebrow' => 'Field days', 'title' => 'Back to the Barind Tract', 'body' => 'Our yearly field trip.'],
                ['image' => null, 'eyebrow' => '', 'title' => 'Reunion 2027', 'body' => ''],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $slides = SitePage::Home->content()['carousel']['slides'];

    expect($slides)->toHaveCount(2)
        ->and(array_is_list($slides))->toBeTrue()
        ->and($slides[0]['image'])->toBeString()->toStartWith('pages/');
    Storage::disk('public')->assertExists($slides[0]['image']);

    $this->get(route('home'))
        ->assertSeeInOrder(['Back to the Barind Tract', 'Our yearly field trip.', 'Reunion 2027'])
        ->assertSee(Storage::disk('public')->url($slides[0]['image']))
        ->assertDontSee('Knowledge Without Boundaries');
});

test('removing every slide hides the slider', function () {
    PageContent::query()->create(['page' => SitePage::Home, 'content' => ['carousel' => ['slides' => []]]]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Stay on the map.')
        ->assertDontSee('data-hero-carousel', false);
});
