<?php

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Monitoring\Actions\PullMembers;
use App\Monitoring\Reads\InactiveMemberRow;
use App\Monitoring\Reads\InactiveMembers;
use App\Monitoring\Reads\MembersByHomeStore;

beforeEach(function () {
    givenDemoStores();
    /** Tuesday 15 December 2026, 10:00 WIB. */
    $this->referenceTime = wib('2026-12-15 10:00');
    $this->totalMembersOf = fn (string $storeCode): int => collect(app(MembersByHomeStore::class)->handle('2026-12-15')->rows)
        ->firstWhere('storeCode', $storeCode)
        ->total;
});

it('brings in every Member of the Store the first time, then only those added or changed', function () {
    $store = demoStore('JKT-01');
    $expected = simulatedStoreSystem('JKT-01')->members(null, $this->referenceTime);

    $first = app(PullMembers::class)->handle($store, $this->referenceTime);

    expect($first)
        ->outcome->toBe(PullOutcome::Success)
        ->firstPull->toBeTrue()
        ->becameConnected->toBeTrue()
        ->recordCount->toBe(count($expected));
    expect(($this->totalMembersOf)('JKT-01'))->toBe(count($expected));
    expect($store->fresh())
        ->status->toBe(StoreStatus::Connected)
        ->lastSuccessfulPullAt(PullKind::Members)->toEqual($this->referenceTime);

    $nextWeek = $this->referenceTime->addWeek();
    $changed = simulatedStoreSystem('JKT-01')->members($this->referenceTime, $nextWeek);
    $again = app(PullMembers::class)->handle($store, $nextWeek);

    expect($again)
        ->outcome->toBe(PullOutcome::Success)
        ->firstPull->toBeFalse()
        ->recordCount->toBe(count($changed))
        ->recordCount->toBeLessThan(count($expected));
    expect(app(MembersByHomeStore::class)->handle('2026-12-22')->rows)
        ->toHaveCount(9);
    expect(collect(app(MembersByHomeStore::class)->handle('2026-12-22')->rows)->firstWhere('storeCode', 'JKT-01')->total)
        ->toBe(count(simulatedStoreSystem('JKT-01')->members(null, $nextWeek)));
});

it('updates a Member that changed, keeping one Member per card number', function () {
    $scripted = givenScriptedStoreSystems(['JKT-01' => ['members' => [scriptedMember('C1', 'Siti Rahma', '2025-01-01')]]]);
    app(PullMembers::class)->handle(demoStore('JKT-01'), $this->referenceTime);

    $scripted->stores['JKT-01']['members'] = [scriptedMember('C1', 'Siti Rahma', '2025-01-01', phone: '081399998888')];
    app(PullMembers::class)->handle(demoStore('JKT-01'), $this->referenceTime->addMinute());

    expect(collect(app(InactiveMembers::class)->paginate('2026-12-15')->items())->map(fn (InactiveMemberRow $row): array => [$row->cardNo, $row->phone])->all())
        ->toBe([['C1', '081399998888']]);
    expect(($this->totalMembersOf)('JKT-01'))->toBe(1);
});

it('fails without saving anything when a Member\'s Home Store is unknown', function () {
    givenScriptedStoreSystems(['JKT-01' => ['members' => [
        scriptedMember('C1', 'Siti Rahma', '2025-01-01'),
        scriptedMember('C2', 'Agus Santoso', '2025-01-01', 'XXX-99'),
    ]]]);

    $result = app(PullMembers::class)->handle(demoStore('JKT-01'), $this->referenceTime);

    expect($result)
        ->outcome->toBe(PullOutcome::Failed)
        ->error->toBe('Kode toko tidak dikenal: XXX-99');
    expect(demoStore('JKT-01')->pulls()->sole()->outcome)->toBe(PullOutcome::Failed);
    expect(demoStore('JKT-01'))
        ->status->toBe(StoreStatus::NotConnected)
        ->lastSuccessfulPullAt(PullKind::Members)->toBeNull();
    expect(($this->totalMembersOf)('JKT-01'))->toBe(0);
});

it('skips a Member Pull at a Reference Time before the Store\'s last one', function () {
    app(PullMembers::class)->handle(demoStore('JKT-01'), $this->referenceTime);

    $result = app(PullMembers::class)->handle(demoStore('JKT-01'), $this->referenceTime->subHour());

    expect($result->outcome)->toBe(PullOutcome::Skipped);
    expect(demoStore('JKT-01')->lastSuccessfulPullAt(PullKind::Members))->toEqual($this->referenceTime);
});
