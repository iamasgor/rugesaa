<?php

use App\Enums\SitePage;
use App\Filament\Pages\SitePages\EditHomePage;
use App\Models\User;
use Livewire\Livewire;

test('the home page shows the announcement bar by default', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('We&#039;re still building this site — more is coming soon.', false);
});

test('an admin turns the announcement bar off', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditHomePage::class)
        ->assertSchemaStateSet(['announcement.enabled' => true])
        ->fillForm(['announcement.enabled' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SitePage::Home->content()['announcement']['enabled'])->toBeFalse();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('more is coming soon');
});

test('an admin changes the announcement message', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditHomePage::class)
        ->fillForm(['announcement.message' => 'Reunion registration closes on Friday.'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get(route('home'))->assertSee('Reunion registration closes on Friday.');
});

test('the message is required while the bar is on', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditHomePage::class)
        ->fillForm(['announcement.enabled' => true, 'announcement.message' => ''])
        ->call('save')
        ->assertHasFormErrors(['announcement.message' => 'required']);
});
