<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;

/**
 * The events routes/console.php schedules when the app boots in a mode.
 *
 * @return list<Event>
 */
function scheduledEventsInMode(string $mode): array
{
    config(['monitoring.mode' => $mode]);
    app()->forgetInstance(Schedule::class);
    ScheduleFacade::clearResolvedInstance(Schedule::class);

    require base_path('routes/console.php');

    return app(Schedule::class)->events();
}

test('live mode schedules the sales and stock Pulls of every active Store every 15 minutes at the current time', function (string $action) {
    $events = collect(scheduledEventsInMode('live'));

    $pull = $events->sole(fn (Event $event): bool => str_contains((string) $event->command, "monitoring:run '{$action}'"));

    expect($pull->expression)->toBe('*/15 * * * *')
        ->and($pull->command)->toContain("monitoring:run '{$action}' --queue")
        ->and($pull->command)->not->toContain('--at');
})->with(['pull-sales', 'pull-stock']);

test('live mode schedules the Member Pulls of every active Store hourly at the current time', function () {
    $events = collect(scheduledEventsInMode('live'));

    $pull = $events->sole(fn (Event $event): bool => str_contains((string) $event->command, "monitoring:run 'pull-members'"));

    expect($pull->expression)->toBe('0 * * * *')
        ->and($pull->command)->toContain("monitoring:run 'pull-members' --queue")
        ->and($pull->command)->not->toContain('--at');
});

test('live mode schedules the late-store check every 5 minutes at the current time', function () {
    $events = collect(scheduledEventsInMode('live'));

    $check = $events->sole(fn (Event $event): bool => str_contains((string) $event->command, "monitoring:run 'check-late'"));

    expect($check->expression)->toBe('*/5 * * * *')
        ->and($check->command)->not->toContain('--at');
});

test('demo mode schedules nothing', function () {
    expect(scheduledEventsInMode('demo'))->toBe([]);
});

test('live mode runs the due Scheduled Reports daily at 07:00 WIB at the current time', function () {
    $events = collect(scheduledEventsInMode('live'));

    $run = $events->sole(fn (Event $event): bool => str_contains((string) $event->command, "monitoring:run 'send-due-reports'"));

    expect($run->expression)->toBe('0 7 * * *')
        ->and($run->timezone)->toBe('Asia/Jakarta')
        ->and($run->command)->not->toContain('--at');
});
