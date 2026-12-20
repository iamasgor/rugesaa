<?php

use App\Filament\Resources\BatchRepresentatives\Pages\CreateBatchRepresentative;
use App\Filament\Resources\BatchRepresentatives\Pages\ListBatchRepresentatives;
use App\Models\BatchRepresentative;
use App\Models\User;
use Livewire\Livewire;

test('the representatives page lists representatives, newest batch first, and is in the menu', function () {
    BatchRepresentative::factory()->create(['name' => 'Karim Uddin', 'passing_year' => 1998, 'phone' => '01711000001']);
    BatchRepresentative::factory()->create(['name' => 'Salma Begum', 'passing_year' => 2012, 'phone' => '01811000002']);

    $this->get(route('representatives'))
        ->assertOk()
        ->assertSee('href="'.route('representatives').'"', false)
        ->assertSeeInOrder(['2012', 'Salma Begum', '01811000002', '1998', 'Karim Uddin', '01711000001'])
        ->assertSee('id="rep-year-option-2012"', false);
});

test('visitors can filter by batch', function () {
    BatchRepresentative::factory()->create(['name' => 'Karim Uddin', 'passing_year' => 1998]);
    BatchRepresentative::factory()->create(['name' => 'Salma Begum', 'passing_year' => 2012]);

    $this->get(route('representatives', ['year' => 2012]))
        ->assertSee('Salma Begum')
        ->assertDontSee('Karim Uddin');
});

test('visitors can search by mobile number however it is typed', function (string $search) {
    BatchRepresentative::factory()->create(['name' => 'Karim Uddin', 'phone' => '01711-000001']);
    BatchRepresentative::factory()->create(['name' => 'Salma Begum', 'phone' => '01811000002']);

    $this->get(route('representatives', ['phone' => $search]))
        ->assertSee('Karim Uddin')
        ->assertDontSee('Salma Begum');
})->with(['01711000001', '+8801711000001', '1711-000001', '000001']);

test('a batch without representatives and an empty search say nothing matched', function () {
    BatchRepresentative::factory()->create(['name' => 'Karim Uddin', 'passing_year' => 1998]);

    $this->get(route('representatives', ['year' => 1801]))
        ->assertDontSee('Karim Uddin')
        ->assertSee('No representative matches your search.');

    $this->get(route('representatives', ['year' => '19']))->assertSee('Karim Uddin');

    $this->get(route('representatives', ['phone' => '01999999999']))
        ->assertDontSee('Karim Uddin')
        ->assertSee('No representative matches your search.');
});

test('admins add a representative with name, passing year and mobile number', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateBatchRepresentative::class)
        ->fillForm(['name' => 'Karim Uddin', 'passing_year' => 1998, 'phone' => '01711000001'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(BatchRepresentative::query()->sole())
        ->name->toBe('Karim Uddin')
        ->passing_year->toBe(1998)
        ->phone->toBe('01711000001');

    Livewire::test(ListBatchRepresentatives::class)
        ->assertCanSeeTableRecords(BatchRepresentative::all());
});

test('the representative form requires all three fields', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateBatchRepresentative::class)
        ->fillForm(['name' => '', 'passing_year' => null, 'phone' => 'abc'])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'passing_year' => 'required', 'phone' => 'regex']);
});

test('searching filters the list in place without reloading the page', function () {
    BatchRepresentative::factory()->create(['name' => 'Karim Uddin', 'passing_year' => 1998, 'phone' => '01711-000001']);
    BatchRepresentative::factory()->create(['name' => 'Salma Begum', 'passing_year' => 2012, 'phone' => '01811000002']);

    Livewire::test('representative-directory')
        ->assertSee(['Karim Uddin', 'Salma Begum'])
        ->set('year', '2012')
        ->call('applyFilters')
        ->assertSee('Salma Begum')
        ->assertDontSee('Karim Uddin')
        ->set('year', '')
        ->set('phone', '+8801711000001')
        ->call('applyFilters')
        ->assertSee('Karim Uddin')
        ->assertDontSee('Salma Begum')
        ->call('resetFilters')
        ->assertSet('phone', '')
        ->assertSet('year', '')
        ->assertSee(['Karim Uddin', 'Salma Begum']);
});

test('a new search starts again from the first page', function () {
    BatchRepresentative::factory()->count(51)->create(['passing_year' => 2012]);

    Livewire::test('representative-directory')
        ->call('gotoPage', 2)
        ->assertSet('paginators.page', 2)
        ->set('year', '2012')
        ->call('applyFilters')
        ->assertSet('paginators.page', 1);
});

test('the batch is picked from a list of batches with representatives, with a search box at the top', function () {
    BatchRepresentative::factory()->create(['name' => 'Karim Uddin', 'passing_year' => 1998]);
    BatchRepresentative::factory()->create(['name' => 'Salma Begum', 'passing_year' => 2012]);

    Livewire::test('representative-directory')
        ->assertSeeHtml('role="listbox"')
        ->assertSeeHtml('id="rep-year-option-1998"')
        ->set('year', '2012')
        ->call('applyFilters')
        ->assertSee('Salma Begum')
        ->assertDontSee('Karim Uddin');
});
