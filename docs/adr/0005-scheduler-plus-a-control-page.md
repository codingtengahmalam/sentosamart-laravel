# Run pulls, checks and report runs on the scheduler and by hand from a control page

Every pull, late-store check and scheduled report run is an action that takes an explicit Reference Time. The Laravel scheduler calls these actions with the current time: sales and stock pulls every 15 minutes, member pulls hourly, the late-store check every 5 minutes and scheduled report runs at 07:00 WIB. Stock is pulled as often as sales, more often than the PRD's "at least hourly", because an hourly stock pull could not meet the 15-minute stockout alert target. The Admin can also start any of them from a control page ("Kontrol demo").

The app runs in one of two modes, set by one setting:

- **Live**: the scheduler runs, and the control page starts actions only at the current time.
- **Demo**: the scheduler is off, and the control page may pick any Reference Time, so every scenario can be shown without waiting.

They are never mixed. Stock observations and stockouts depend on the order of pulls, so a hand-picked Reference Time ahead of the clock followed by a scheduled pull at the real time would open and close stockouts in the wrong order.

This deliberately differs from sentosamart-next, which has no scheduler and runs everything by hand (its ADR 0005). It dropped the scheduler because a worker and job queue cost real effort on its stack and the demo has no real stores. In Laravel, the scheduler and queue worker come with the framework. Keeping them restores the PRD's timing targets: an alert within 15 minutes and reports before 08:00 WIB.

## Consequences

- Production runs a queue worker and a scheduler next to the web app. Pulls run as one queued job per store and kind, with a lock per store and kind. Runs started from the control page are tracked as a batch.
- A failed report delivery is retried by the queue with backoff (1, 5 and 15 minutes) before it is marked Failed and the BI Lead is emailed. That still lands before 08:00 WIB.
- Tests never depend on the clock: they call the actions with explicit Reference Times, exactly as the control page does.
