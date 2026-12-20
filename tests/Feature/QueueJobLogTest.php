<?php

use App\Enums\QueueJobStatus;
use App\Filament\Resources\QueueJobLogs\Pages\ListQueueJobLogs;
use App\Models\QueueJobLog;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('a queued job that runs is logged as done with its duration', function () {
    dispatch(function (): void {});

    $log = QueueJobLog::query()->sole();

    expect($log->status)->toBe(QueueJobStatus::Processed)
        ->and($log->attempt)->toBe(1)
        ->and($log->finished_at)->not->toBeNull()
        ->and($log->duration_ms)->toBeInt();
});

test('a job that throws is marked to retry, then failed with the error once the worker gives up', function () {
    dispatch(function (): void {
        throw new RuntimeException('The SMS gateway did not answer.');
    })->onConnection('database');

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 2]);

    expect(QueueJobLog::query()->sole())
        ->status->toBe(QueueJobStatus::Retrying)
        ->exception->toBe('RuntimeException: The SMS gateway did not answer.');

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 2]);

    $logs = QueueJobLog::query()->orderBy('attempt')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs->pluck('attempt')->all())->toBe([1, 2])
        ->and($logs->last()->status)->toBe(QueueJobStatus::Failed)
        ->and($logs->last()->canBeRetried())->toBeTrue();
});

test('an admin sees the queue log with counts and retries a failed job', function () {
    $this->actingAs(User::factory()->admin()->create());

    QueueJobLog::factory()->count(2)->create();
    $failed = QueueJobLog::factory()->failed()->create();
    DB::table('failed_jobs')->insert([
        'uuid' => $failed->job_uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['uuid' => $failed->job_uuid, 'displayName' => $failed->name, 'job' => 'Illuminate\\Queue\\CallQueuedHandler@call', 'data' => [], 'attempts' => 1]),
        'exception' => 'RuntimeException',
        'failed_at' => now(),
    ]);

    Livewire::test(ListQueueJobLogs::class)
        ->assertOk()
        ->assertSee(['0 jobs waiting in the queue', '1 failed job kept for retry', 'MemberLoginDetails', 'The SMS gateway did not answer.'])
        ->assertCanSeeTableRecords(QueueJobLog::all())
        ->set('activeTab', QueueJobStatus::Failed->value)
        ->assertCanSeeTableRecords([$failed])
        ->assertCanNotSeeTableRecords(QueueJobLog::query()->whereKeyNot($failed->id)->get())
        ->callAction(TestAction::make('retry')->table($failed))
        ->assertNotified('Job queued again');

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(1)
        ->and($failed->canBeRetried())->toBeFalse();
});

test('the retry option shows only for failed jobs still kept for retry', function () {
    $this->actingAs(User::factory()->admin()->create());

    $done = QueueJobLog::factory()->create();
    $failedButCleared = QueueJobLog::factory()->failed()->create();

    Livewire::test(ListQueueJobLogs::class)
        ->assertActionHidden(TestAction::make('retry')->table($done))
        ->assertActionHidden(TestAction::make('retry')->table($failedButCleared));
});

test('members cannot open the queue log', function () {
    $this->actingAs(User::factory()->create())
        ->get(ListQueueJobLogs::getUrl())
        ->assertForbidden();
});

test('entries older than 30 days are pruned', function () {
    QueueJobLog::factory()->create(['created_at' => now()->subDays(31)]);
    $recent = QueueJobLog::factory()->create(['created_at' => now()->subDays(29)]);

    $this->artisan('model:prune', ['--model' => [QueueJobLog::class]]);

    expect(QueueJobLog::query()->pluck('id')->all())->toBe([$recent->id]);
});
