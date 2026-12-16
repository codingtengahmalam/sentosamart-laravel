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

test('live mode schedules the sales Pull of every active Store every 15 minutes at the current time', function () {
    $events = collect(scheduledEventsInMode('live'));

    $salesPull = $events->sole(fn (Event $event): bool => str_contains((string) $event->command, 'monitoring:run'));

    expect($salesPull->expression)->toBe('*/15 * * * *')
        ->and($salesPull->command)->toContain("monitoring:run 'pull-sales' --queue")
        ->and($salesPull->command)->not->toContain('--at');
});

test('demo mode schedules nothing', function () {
    expect(scheduledEventsInMode('demo'))->toBe([]);
});
