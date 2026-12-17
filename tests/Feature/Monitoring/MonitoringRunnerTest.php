<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Models\Pull;
use App\Models\Store;
use App\Monitoring\MonitoringRunner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config(['monitoring.pulls.sales_history_days' => 1]);
    givenDemoStores();

    /*
    | Everything a run records: its Pulls, Late Periods, Stores' last successful Pulls and
    | status, and what the Pulls saved. `$this->recordedBy($run)` returns it after running
    | `$run` inside a transaction it then rolls back, so a second run starts from the same state.
    */
    $this->recorded = fn (): array => [
        'pulls' => Pull::query()->with('store')->orderBy('store_id')->orderBy('kind')->get()
            ->map(fn (Pull $pull): array => [$pull->store->code, $pull->kind, $pull->reference_time->toIso8601String(), $pull->outcome, $pull->error, $pull->record_count])
            ->all(),
        'stores' => Store::query()->orderBy('code')->get()
            ->map(fn (Store $store): array => [$store->code, $store->status, $store->last_sales_pull_at?->toIso8601String(), $store->last_stock_pull_at?->toIso8601String(), $store->last_members_pull_at?->toIso8601String()])
            ->all(),
        'late periods' => DB::table('late_periods')->orderBy('store_id')->get(['store_id', 'started_at', 'ended_at'])->map(fn ($row): array => (array) $row)->all(),
        'saved' => collect(['sale_lines', 'stock_batches', 'stock_observations', 'carried_products', 'stockouts', 'members', 'alerts'])
            ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
            ->all(),
    ];
    $this->recordedBy = function (Closure $run): array {
        DB::beginTransaction();
        $run();
        $recorded = ($this->recorded)();
        DB::rollBack();

        return $recorded;
    };
});

it('records the same results for one Store from Kontrol demo as from monitoring:run', function (string $action) {
    $viaCommand = ($this->recordedBy)(fn () => $this->artisan('monitoring:run', ['action' => $action, '--store' => 'JKT-01', '--at' => '2026-12-15 10:00'])->assertSuccessful()->run());
    $viaPage = ($this->recordedBy)(fn () => app(MonitoringRunner::class)->run($action, wib('2026-12-15 10:00'), demoStore('JKT-01')));

    expect($viaCommand['pulls'])->toHaveCount(1)
        ->and($viaPage)->toEqual($viaCommand);
})->with(['pull-sales', 'pull-stock', 'pull-members']);

it('records the same results for every Store from a Kontrol demo job batch as from monitoring:run', function () {
    demoStore('JBR-02')->update(['access_token' => 'salah']);

    $viaCommand = ($this->recordedBy)(fn () => $this->artisan('monitoring:run', ['action' => 'pull-sales', '--at' => '2026-12-15 10:00'])->assertFailed()->run());
    $viaPage = ($this->recordedBy)(fn () => app(MonitoringRunner::class)->run('pull-sales', wib('2026-12-15 10:00'), queue: true));

    expect($viaCommand['pulls'])->toHaveCount(9)
        ->and(collect($viaCommand['pulls'])->where(3, PullOutcome::Failed)->pluck(0)->all())->toBe(['JBR-02'])
        ->and($viaPage)->toEqual($viaCommand);
});

it('records the same Late Periods from a Kontrol demo late-store check as from monitoring:run', function () {
    app(MonitoringRunner::class)->run('pull-sales', wib('2026-12-15 10:00'), demoStore('JKT-01'));

    $viaCommand = ($this->recordedBy)(fn () => $this->artisan('monitoring:run', ['action' => 'check-late', '--at' => '2026-12-15 12:01'])->assertSuccessful()->run());
    $viaPage = ($this->recordedBy)(fn () => app(MonitoringRunner::class)->run('check-late', wib('2026-12-15 12:01')));

    expect($viaCommand['late periods'])->toHaveCount(1)
        ->and($viaPage)->toEqual($viaCommand);
});

it('runs an Action at a chosen Reference Time in demo mode', function () {
    app(MonitoringRunner::class)->run('pull-stock', wib('2026-12-15 10:00'), demoStore('JKT-01'));

    expect(demoStore('JKT-01')->pulls()->sole())
        ->kind->toBe(PullKind::Stock)
        ->outcome->toBe(PullOutcome::Success)
        ->reference_time->toEqual(wib('2026-12-15 10:00'));
});

it('refuses a chosen Reference Time in live mode and records nothing', function () {
    config(['monitoring.mode' => 'live']);

    expect(fn () => app(MonitoringRunner::class)->run('pull-stock', wib('2026-12-15 10:00'), demoStore('JKT-01')))
        ->toThrow(ValidationException::class);

    expect(Pull::query()->count())->toBe(0);
});

it('runs at the current time in live mode', function () {
    config(['monitoring.mode' => 'live']);
    $this->travelTo(wib('2026-12-15 10:00'));

    app(MonitoringRunner::class)->run('pull-stock', store: demoStore('JKT-01'));

    expect(demoStore('JKT-01')->pulls()->sole()->reference_time)->toEqual(wib('2026-12-15 10:00'));
});
