<?php

use App\Enums\AlertKind;
use App\Enums\PullKind;
use App\Mail\LateStoreAlert;
use App\Models\Alert;
use App\Models\LatePeriod;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\PullFromStoreSystem;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\StartResponding;
use App\Monitoring\Actions\StopResponding;
use App\Monitoring\Reads\LateStores;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    givenDemoStores();
    config(['monitoring.pulls.sales_history_days' => 1]);
    /** Tuesday 15 December 2026, 10:00 WIB. */
    $this->t0 = wib('2026-12-15 10:00');
    $this->at = fn (int $minutes) => $this->t0->addMinutes($minutes);
    $this->pullAll = function (string $storeCode, int $minutes): void {
        foreach (PullKind::cases() as $kind) {
            PullFromStoreSystem::for($kind)->handle(demoStore($storeCode), ($this->at)($minutes));
        }
    };
    $this->check = fn (int $minutes) => app(CheckLateStores::class)->handle(($this->at)($minutes));
    $this->lateCodesAt = fn (int $minutes): array => collect(app(LateStores::class)->currentIds(($this->at)($minutes)))
        ->map(fn (int $id): string => Store::query()->findOrFail($id)->code)->sort()->values()->all();
    Mail::fake();
});

it('opens one Late Period for a Store that stopped responding, emailing each BI Lead once, and a second check sends nothing', function () {
    $dewi = User::factory()->biLead()->create();
    $arif = User::factory()->biLead()->create();
    $disabledBiLead = User::factory()->biLead()->disabled()->create();
    $regionalManager = User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    ($this->pullAll)('JKT-01', 0);
    app(StopResponding::class)->handle(demoStore('JKT-01'));
    ($this->pullAll)('JKT-01', 30);
    ($this->pullAll)('JKT-01', 60);

    ($this->check)(120);

    expect(LatePeriod::query()->count())->toBe(0);
    Mail::assertNothingOutgoing();

    ($this->check)(121);

    expect(LatePeriod::query()->sole())
        ->store_id->toBe(demoStore('JKT-01')->id)
        ->started_at->toEqual(($this->at)(121))
        ->ended_at->toBeNull();
    expect(($this->lateCodesAt)(121))->toBe(['JKT-01']);
    expect(Alert::query()->sole())
        ->kind->toBe(AlertKind::LateStore)
        ->late_period_id->toBe(LatePeriod::query()->sole()->id);
    Mail::assertSentCount(2);
    Mail::assertSent(LateStoreAlert::class, fn (LateStoreAlert $mail): bool => $mail->hasTo($dewi->email));
    Mail::assertSent(LateStoreAlert::class, fn (LateStoreAlert $mail): bool => $mail->hasTo($arif->email));
    Mail::assertNotSent(LateStoreAlert::class, fn (LateStoreAlert $mail): bool => $mail->hasTo($disabledBiLead->email) || $mail->hasTo($regionalManager->email));

    $store = demoStore('JKT-01');
    Mail::assertSent(LateStoreAlert::class, function (LateStoreAlert $mail) use ($store): bool {
        $mail->assertHasSubject("[Data telat] {$store->name} tidak bisa ditarik sejak 10.00 WIB");
        $mail->assertSeeInText("Data {$store->name} telat lebih dari 2 jam");
        $mail->assertSeeInText('Percobaan gagal');
        $mail->assertSeeInText('6 kali');
        $mail->assertSeeInText('Sistem toko tidak merespons');
        $mail->assertSeeInText($store->region->name);
        $mail->assertSeeInText(route('data-status.index'));
        $mail->assertSeeInText('Alert ini tidak dikirim ulang sampai data toko masuk lagi.');
        $mail->assertSeeInHtml('Data telat');

        return true;
    });

    ($this->check)(180);

    expect(LatePeriod::query()->count())->toBe(1);
    expect(Alert::query()->count())->toBe(1);
    Mail::assertSentCount(2);
});

it('closes the Late Period with the Pull that brings every kind back within 2 hours, without an email', function () {
    User::factory()->biLead()->create();
    ($this->pullAll)('JKT-01', 0);
    app(StopResponding::class)->handle(demoStore('JKT-01'));
    ($this->check)(150);
    Mail::assertSentCount(1);

    app(StartResponding::class)->handle(demoStore('JKT-01'));
    app(PullSales::class)->handle(demoStore('JKT-01'), ($this->at)(180));

    // Stock and Members are still from 10.00: still Late.
    expect(($this->lateCodesAt)(180))->toBe(['JKT-01']);

    ($this->pullAll)('JKT-01', 181);

    expect(LatePeriod::query()->sole())
        ->started_at->toEqual(($this->at)(150))
        ->ended_at->toEqual(($this->at)(181));
    expect(($this->lateCodesAt)(181))->toBe([]);
    expect(app(LateStores::class)->isLate(demoStore('JKT-01'), ($this->at)(170)))->toBeTrue();
    expect(app(LateStores::class)->isLate(demoStore('JKT-01'), ($this->at)(181)))->toBeFalse();
    expect(app(LateStores::class)->overlapping(($this->at)(170), ($this->at)(240))->pluck('store.code')->all())->toBe(['JKT-01']);
    expect(app(LateStores::class)->overlapping(($this->at)(181), ($this->at)(240)))->toBeEmpty();
    Mail::assertSentCount(1);

    ($this->check)(200);

    expect(LatePeriod::query()->count())->toBe(1);
    Mail::assertSentCount(1);
});

it('never makes a Not Connected Store Late, even when its Pulls fail', function () {
    User::factory()->biLead()->create();
    app(StopResponding::class)->handle(demoStore('JTM-01'));
    ($this->pullAll)('JTM-01', 0);

    $results = ($this->check)(300);

    expect(collect($results)->pluck('store.code'))->not->toContain('JTM-01');
    expect(LatePeriod::query()->count())->toBe(0);
    expect(Alert::query()->count())->toBe(0);
    Mail::assertNothingOutgoing();
});

it('does not make a quiet Store Late while its Pulls succeed with no transactions', function () {
    User::factory()->biLead()->create();
    // 23:00 WIB, then 00:30 WIB: the Store is closed.
    $night = 13 * 60;
    ($this->pullAll)('JKT-02', $night);
    $quiet = app(PullSales::class)->handle(demoStore('JKT-02'), ($this->at)($night + 90));
    expect($quiet->recordCount)->toBe(0);
    ($this->pullAll)('JKT-02', $night + 90);

    $results = ($this->check)($night + 210);

    expect(collect($results)->filter->late)->toBeEmpty();
    expect(LatePeriod::query()->count())->toBe(0);
    Mail::assertNothingOutgoing();
});

it('counts a kind never pulled from the moment the Store connected', function () {
    $biLead = User::factory()->biLead()->create();
    // Connects it; no stock or Member Pull yet.
    app(PullSales::class)->handle(demoStore('JKT-01'), $this->t0);

    ($this->check)(120);
    expect(LatePeriod::query()->count())->toBe(0);

    ($this->check)(121);

    expect(LatePeriod::query()->sole()->last_success_at)->toBeNull();
    $store = demoStore('JKT-01');
    Mail::assertSent(LateStoreAlert::class, function (LateStoreAlert $mail) use ($biLead, $store): bool {
        $mail->assertHasSubject("[Data telat] {$store->name} tidak bisa ditarik sejak 10.00 WIB");
        $mail->assertSeeInText('Belum lengkap');
        $mail->assertSeeInText('Belum ada tarikan baru');

        return $mail->hasTo($biLead->email);
    });
});
