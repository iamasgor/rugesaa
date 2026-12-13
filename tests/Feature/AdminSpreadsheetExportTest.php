<?php

use App\Enums\PaymentStatus;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Models\MemberProfile;
use App\Models\Payment;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('admins download the members table as csv, without admin accounts', function () {
    $member = User::factory()->create(['name' => 'Karim Uddin', 'email' => 'karim@example.com']);
    MemberProfile::factory()->for($member)->create(['phone' => '01711000001', 'batch' => '2001']);

    $csv = Livewire::test(ListMembers::class)
        ->callAction(TestAction::make('export_csv')->table())
        ->assertFileDownloaded('members-'.now()->format('Y-m-d').'.csv')
        ->effects['download']['content'];

    $csv = base64_decode($csv);

    expect($csv)
        ->toContain('"Member ID",Name,Email,"Mobile Number"')
        ->toContain('"Karim Uddin",karim@example.com,01711000001')
        ->not->toContain(auth()->user()->email);
});

test('the export follows the table search', function () {
    MemberProfile::factory()->for(User::factory()->create(['name' => 'Karim Uddin']))->create();
    MemberProfile::factory()->for(User::factory()->create(['name' => 'Salma Begum']))->create();

    $csv = base64_decode(Livewire::test(ListMembers::class)
        ->searchTable('Salma')
        ->callAction(TestAction::make('export_csv')->table())
        ->effects['download']['content']);

    expect($csv)->toContain('Salma Begum')->not->toContain('Karim Uddin');
});

test('admins download transactions as an excel file', function () {
    Payment::factory()->paid()->create(['tran_id' => 'MEM-000123']);

    Livewire::test(ListPayments::class)
        ->callAction(TestAction::make('export_xlsx')->schemaComponent('filterActions', schema: 'tableFiltersForm'))
        ->assertFileDownloaded(
            'transactions-'.now()->format('Y-m-d').'.xlsx',
            contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
});

test('the transactions csv lists the invoice, amount and status', function () {
    Payment::factory()->paid()->create(['tran_id' => 'MEM-000123', 'amount' => 1500]);

    $csv = base64_decode(Livewire::test(ListPayments::class)
        ->callAction(TestAction::make('export_csv')->schemaComponent('filterActions', schema: 'tableFiltersForm'))
        ->effects['download']['content']);

    expect($csv)->toContain('Invoice,Member,"Member ID",For,Amount')
        ->toContain('MEM-000123')
        ->toContain('1500');
});

test('the transactions filter bar resets the status filter and exports only what it shows', function () {
    Payment::factory()->paid()->create(['tran_id' => 'MEM-000123']);
    Payment::factory()->create(['tran_id' => 'MEM-000456', 'status' => PaymentStatus::Failed]);

    $page = Livewire::test(ListPayments::class)
        ->filterTable('status', PaymentStatus::Paid->value);

    $csv = base64_decode($page
        ->callAction(TestAction::make('export_csv')->schemaComponent('filterActions', schema: 'tableFiltersForm'))
        ->effects['download']['content']);

    expect($csv)->toContain('MEM-000123')->not->toContain('MEM-000456');

    $page->callAction(TestAction::make('resetTableFilters')->schemaComponent('filterActions', schema: 'tableFiltersForm'))
        ->assertCanSeeTableRecords(Payment::all());
});
