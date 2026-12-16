<?php

use App\Enums\AlertKind;
use App\Enums\PullKind;
use App\Enums\SalesDropOutcome;
use App\Mail\SalesDropAlert;
use App\Models\Alert;
use App\Models\SalesDropEvaluation;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\ClearSalesDrop;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\SetSalesDrop;
use App\Monitoring\Rules\BusinessDay;
use Illuminate\Support\Facades\Mail;

/*
| Tuesday 15 December 2026 is "today". Each scripted Store sells its usual amount before 10.00
| on earlier Tuesdays (plus a big sale at 10.30 that a 10.00 comparison must ignore), and
| today's amount before 10.00. Worked examples ported from sentosamart-next
| (lib/monitoring/sales-drop.test.ts).
*/
beforeEach(function () {
    givenDemoStores();
    Mail::fake();
    $this->tuesdayBefore = fn (int $weeks): string => BusinessDay::addDays('2026-12-15', -7 * $weeks);
    /** @param  array<int, int>  $usual  Net Sales before 10.00 by weeks before today. */
    $this->tuesdays = function (array $usual, int $today): array {
        $lines = [];

        foreach ($usual as $weeks => $amount) {
            $day = ($this->tuesdayBefore)($weeks);
            $lines[] = scriptedSaleLine("{$day} 08:00", intdiv($amount, 2));
            $lines[] = scriptedSaleLine("{$day} 09:45", $amount - intdiv($amount, 2));
            $lines[] = scriptedSaleLine("{$day} 10:30", 1_000_000);
        }

        $lines[] = scriptedSaleLine('2026-12-15 09:30', $today);

        return $lines;
    };
    $this->fourWeeks = fn (int $amount): array => [1 => $amount, 2 => $amount, 3 => $amount, 4 => $amount];
    $this->pullSales = function (string $at, string ...$storeCodes): void {
        foreach ($storeCodes as $storeCode) {
            app(PullSales::class)->handle(demoStore($storeCode), wib($at));
        }
    };
    $this->pullEverything = function (string $at, string $storeCode): void {
        foreach (PullKind::cases() as $kind) {
            PullFromStoreSystem::for($kind)->handle(demoStore($storeCode), wib($at));
        }
    };
    $this->salesDropCodes = fn (): array => Alert::query()->where('kind', AlertKind::SalesDrop)->with('store')->get()
        ->pluck('store.code')->sort()->values()->all();
    $this->evaluationOf = fn (string $storeCode): ?SalesDropEvaluation => SalesDropEvaluation::query()
        ->where('store_id', demoStore($storeCode)->id)->first();
});

it('from 10.00 evaluates each Store once per Business Day, and alerts the Region\'s Regional Managers at 20% or more below the weekday baseline', function () {
    givenScriptedStoreSystems([
        // Exactly 20% below.
        'JKT-01' => ['lines' => ($this->tuesdays)(($this->fourWeeks)(100_000), 80_000)],
        // 19.9% below.
        'JKT-02' => ['lines' => ($this->tuesdays)(($this->fourWeeks)(100_000), 80_100)],
        // Its Region has no Regional Manager.
        'JBR-01' => ['lines' => ($this->tuesdays)(($this->fourWeeks)(100_000), 50_000)],
    ]);
    $yohana = User::factory()->regionalManager(demoStore('JKT-01')->region)->create(['name' => 'Yohana']);
    $dian = User::factory()->regionalManager(demoStore('JKT-01')->region)->create(['name' => 'Dian']);
    $bambang = User::factory()->regionalManager(demoStore('JTM-01')->region)->create(['name' => 'Bambang']);
    $biLead = User::factory()->biLead()->create();

    ($this->pullSales)('2026-12-15 09:59', 'JKT-01', 'JKT-02', 'JBR-01');

    expect(($this->salesDropCodes)())->toBe([]);
    expect(SalesDropEvaluation::query()->count())->toBe(0);
    Mail::assertNothingOutgoing();

    ($this->pullSales)('2026-12-15 10:00', 'JKT-01', 'JKT-02', 'JBR-01');

    expect(($this->salesDropCodes)())->toBe(['JBR-01', 'JKT-01']);
    Mail::assertSentCount(2);
    Mail::assertSent(SalesDropAlert::class, fn (SalesDropAlert $mail): bool => $mail->hasTo($yohana->email));
    Mail::assertSent(SalesDropAlert::class, fn (SalesDropAlert $mail): bool => $mail->hasTo($dian->email));
    Mail::assertNotSent(SalesDropAlert::class, fn (SalesDropAlert $mail): bool => $mail->hasTo($bambang->email) || $mail->hasTo($biLead->email));

    $store = demoStore('JKT-01');
    Mail::assertSent(SalesDropAlert::class, function (SalesDropAlert $mail) use ($store): bool {
        $mail->assertHasSubject("[Penjualan turun] {$store->name} ▼ 20,0% hari ini");
        $mail->assertSeeInText("Penjualan {$store->name} turun");
        $mail->assertSeeInText('Penjualan sampai 10.00 WIB');
        $mail->assertSeeInText('Rp80.000');
        $mail->assertSeeInText('Rata-rata Selasa sampai 10.00 WIB');
        $mail->assertSeeInText('Rp100.000');
        $mail->assertSeeInText('▼ 20,0%');
        $mail->assertSeeInText($store->region->name);
        $mail->assertSeeInText(route('sales.index', ['region' => $store->region_id, 'store' => $store->id]));
        $mail->assertSeeInText('Alert ini dikirim sekali per toko per hari.');
        $mail->assertSeeInHtml('Penjualan turun');

        return true;
    });

    expect(($this->evaluationOf)('JKT-01'))
        ->business_day->toBe('2026-12-15')
        ->evaluated_at->toEqual(wib('2026-12-15 10:00'))
        ->net_sales->toBe(80_000)
        ->baseline_average->toBe(100_000)
        ->ratio->toBe('0.8000')
        ->baseline_days->toBe(['2026-12-08', '2026-12-01', '2026-11-24', '2026-11-17'])
        ->outcome->toBe(SalesDropOutcome::Drop);
    expect(($this->evaluationOf)('JKT-02'))
        ->net_sales->toBe(80_100)
        ->baseline_average->toBe(100_000)
        ->ratio->toBe('0.8010')
        ->outcome->toBe(SalesDropOutcome::NoDrop);
    expect(Alert::query()->whereBelongsTo(demoStore('JBR-01'))->sole())
        ->occurrence->toBe('sales-drop:'.demoStore('JBR-01')->id.':2026-12-15')
        ->recipients->toBeEmpty();

    ($this->pullSales)('2026-12-15 10:15', 'JKT-01', 'JKT-02', 'JBR-01');
    // By 15.00 the usual Tuesday has its 10.30 sale and JKT-02 would be far below, but it was
    // already evaluated at 10.00.
    ($this->pullSales)('2026-12-15 15:00', 'JKT-01', 'JKT-02', 'JBR-01');

    expect(SalesDropEvaluation::query()->count())->toBe(3);
    expect(($this->salesDropCodes)())->toBe(['JBR-01', 'JKT-01']);
    Mail::assertSentCount(2);
});

it('skips a Late Store without using up its day, and evaluates it at the first sales Pull after it caught up', function () {
    givenScriptedStoreSystems(['JKT-01' => ['lines' => ($this->tuesdays)(($this->fourWeeks)(100_000), 50_000)]]);
    $regionalManager = User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    ($this->pullSales)('2026-12-15 07:00', 'JKT-01');
    // Stock and Members were never pulled: 2 hours after it connected, the check makes it Late.
    app(CheckLateStores::class)->handle(wib('2026-12-15 09:01'));

    ($this->pullSales)('2026-12-15 10:00', 'JKT-01');

    expect(($this->salesDropCodes)())->toBe([]);
    expect(SalesDropEvaluation::query()->count())->toBe(0);

    // Its sales Pull at 10.30 comes before the stock and Member Pulls that catch it up.
    ($this->pullEverything)('2026-12-15 10:30', 'JKT-01');
    expect(SalesDropEvaluation::query()->count())->toBe(0);

    ($this->pullSales)('2026-12-15 11:00', 'JKT-01');

    expect(($this->salesDropCodes)())->toBe(['JKT-01']);
    expect(($this->evaluationOf)('JKT-01')->evaluated_at)->toEqual(wib('2026-12-15 11:00'));
    Mail::assertSentCount(1);
    Mail::assertSent(SalesDropAlert::class, fn (SalesDropAlert $mail): bool => $mail->hasTo($regionalManager->email));
});

it('leaves days with a Late Period out of the baseline, and doesn\'t evaluate with fewer than 4 days', function () {
    givenScriptedStoreSystems([
        // Counted with its Late Tuesday the baseline would be 87.500, and 80.000 no drop.
        'JKT-01' => ['lines' => ($this->tuesdays)([1 => 50_000, 2 => 100_000, 3 => 100_000, 4 => 100_000, 5 => 100_000], 80_000)],
        // Only 3 Tuesdays without a Late Period since its first sale.
        'JKT-02' => ['lines' => ($this->tuesdays)(($this->fourWeeks)(100_000), 10_000)],
    ]);
    $lateTuesday = ($this->tuesdayBefore)(1);
    ($this->pullEverything)("{$lateTuesday} 07:00", 'JKT-01');
    ($this->pullEverything)("{$lateTuesday} 07:00", 'JKT-02');
    app(CheckLateStores::class)->handle(wib("{$lateTuesday} 09:01"));
    ($this->pullEverything)("{$lateTuesday} 09:30", 'JKT-01');
    ($this->pullEverything)("{$lateTuesday} 09:30", 'JKT-02');

    ($this->pullSales)('2026-12-15 10:00', 'JKT-01', 'JKT-02');

    expect(($this->salesDropCodes)())->toBe(['JKT-01']);
    expect(($this->evaluationOf)('JKT-01'))
        ->net_sales->toBe(80_000)
        ->baseline_average->toBe(100_000)
        ->baseline_days->toBe(['2026-12-01', '2026-11-24', '2026-11-17', '2026-11-10'])
        ->outcome->toBe(SalesDropOutcome::Drop);
    expect(($this->evaluationOf)('JKT-02'))->toBeNull();
});

it('alerts on a Store under the simulator\'s sales drop scenario, until its reset', function () {
    config(['monitoring.pulls.sales_history_days' => 28]);
    $regionalManager = User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    $asOf = wib('2026-12-15 23:59');
    $usual = simulatedDailyTotals('JKT-01', '2026-12-15', '2026-12-15', $asOf)['2026-12-15'];

    app(SetSalesDrop::class)->handle(demoStore('JKT-01'), '2026-12-15', 0.3);

    expect(simulatedDailyTotals('JKT-01', '2026-12-15', '2026-12-15', $asOf)['2026-12-15'])->toBeLessThan(intdiv($usual, 2));

    ($this->pullSales)('2026-12-15 09:00', 'JKT-01', 'JKT-02');
    ($this->pullSales)('2026-12-15 13:00', 'JKT-01', 'JKT-02');

    expect(($this->salesDropCodes)())->toBe(['JKT-01']);
    expect(($this->evaluationOf)('JKT-02')->outcome)->toBe(SalesDropOutcome::NoDrop);
    Mail::assertSent(SalesDropAlert::class, fn (SalesDropAlert $mail): bool => $mail->hasTo($regionalManager->email));

    app(ClearSalesDrop::class)->handle(demoStore('JKT-01'));

    expect(simulatedDailyTotals('JKT-01', '2026-12-15', '2026-12-15', $asOf)['2026-12-15'])->toBe($usual);
});
