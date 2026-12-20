<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

test('the scheduler runs a queue worker every minute that exits once the queue is empty', function () {
    $worker = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'queue:work'));

    expect($worker)->not->toBeNull()
        ->and($worker->expression)->toBe('* * * * *')
        ->and($worker->command)->toContain('--stop-when-empty')
        ->and($worker->command)->toContain('--max-time=50')
        ->and($worker->withoutOverlapping)->toBeTrue()
        ->and($worker->runInBackground)->toBeTrue();
});
