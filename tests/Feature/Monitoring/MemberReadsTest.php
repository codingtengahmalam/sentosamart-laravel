<?php

use App\Enums\SaleLineType;
use App\Models\Region;
use App\Models\Store;
use App\Monitoring\Actions\PullMembers;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Reads\HomeStoreMembersRow;
use App\Monitoring\Reads\InactiveMemberRow;
use App\Monitoring\Reads\InactiveMembers;
use App\Monitoring\Reads\MembersByHomeStore;
use App\Monitoring\Reads\MemberShare;
use App\Monitoring\Reads\MemberShareRow;

/*
| Tuesday 15 December 2026 is "today". JKT-01's Members sit on the edges of the 30- and 60-day
| windows, with purchases at JKT-01 and JKT-02; JBR-01 has one Member. Worked example ported
| from sentosamart-next (lib/monitoring/members.test.ts).
*/
beforeEach(function () {
    givenDemoStores();
    givenScriptedStoreSystems([
        'JKT-01' => [
            'members' => [
                scriptedMember('CARD-A', 'Ayu Lestari', '2026-12-01'),
                // Joined exactly 30 days ago: still New.
                scriptedMember('CARD-B', 'Bayu Pratama', '2026-11-15'),
                // Joined 31 days ago, no purchase: Active.
                scriptedMember('CARD-C', 'Citra Utami', '2026-11-14'),
                // Joined exactly 60 days ago, no purchase: still Active.
                scriptedMember('CARD-D', 'Dimas Wibowo', '2026-10-16'),
                // Joined 61 days ago, no purchase: Inactive.
                scriptedMember('CARD-E', 'Eko Saputra', '2026-10-15', phone: '0857 2210 6684'),
                // Bought at the Home Store 5 days ago: Active.
                scriptedMember('CARD-F', 'Fitri Hakim', '2025-01-01'),
                // Bought only at another Store (JKT-02) 25 days ago: Active.
                scriptedMember('CARD-G', 'Galih Siregar', '2025-01-01'),
                // Last bought 86 days ago; a later return is not a purchase: Inactive.
                scriptedMember('CARD-H', 'Hadi Santoso', '2025-01-01', phone: '081344719093'),
            ],
            'lines' => [
                scriptedSaleLine('2026-12-10 12:00', 40_000, card: 'CARD-F'),
                scriptedSaleLine('2026-09-20 12:00', 25_000, card: 'CARD-H'),
                scriptedSaleLine('2026-12-01 12:00', -10_000, card: 'CARD-H', type: SaleLineType::Return),
                scriptedSaleLine('2026-12-15 08:00', 40_000, card: 'CARD-F'),
                scriptedSaleLine('2026-12-15 09:00', 60_000),
            ],
        ],
        'JKT-02' => [
            'lines' => [
                scriptedSaleLine('2026-11-20 12:00', 30_000, card: 'CARD-G'),
                scriptedSaleLine('2026-12-15 09:30', 50_000),
            ],
        ],
        'JBR-01' => [
            'members' => [scriptedMember('CARD-J', 'Joko Susanti', '2025-05-05', 'JBR-01')],
            'lines' => [
                scriptedSaleLine('2026-12-15 08:30', 60_000, card: 'CARD-J'),
                scriptedSaleLine('2026-12-15 09:30', 240_000),
            ],
        ],
    ]);

    /** Tuesday 15 December 2026, 10:00 WIB. */
    $referenceTime = wib('2026-12-15 10:00');
    foreach (Store::query()->orderBy('code')->get() as $store) {
        app(PullSales::class)->handle($store, $referenceTime);
        app(PullMembers::class)->handle($store, $referenceTime);
    }

    $this->countsOf = fn (string $storeCode, string $asOfDay = '2026-12-15'): array => (array) collect(app(MembersByHomeStore::class)->handle($asOfDay)->rows)
        ->first(fn (HomeStoreMembersRow $row): bool => $row->storeCode === $storeCode);
    $this->inactiveNames = fn (array $filters = []): array => collect(app(InactiveMembers::class)->paginate('2026-12-15', ...$filters)->items())
        ->map(fn (InactiveMemberRow $row): string => $row->name)
        ->all();
});

it('counts New Members apart from Active and Inactive ones, on the edges of the 30- and 60-day windows', function () {
    expect(($this->countsOf)('JKT-01'))->toMatchArray(['newMembers' => 2, 'active' => 4, 'inactive' => 2, 'total' => 8]);
    expect(($this->countsOf)('JBR-01'))->toMatchArray(['newMembers' => 0, 'active' => 1, 'inactive' => 0, 'total' => 1]);
    expect(($this->countsOf)('JTM-01'))->toMatchArray(['newMembers' => 0, 'active' => 0, 'inactive' => 0, 'total' => 0]);
    expect((array) app(MembersByHomeStore::class)->handle('2026-12-15')->totals)
        ->toBe(['newMembers' => 2, 'active' => 5, 'inactive' => 2, 'total' => 9]);
});

it('moves Members across the windows as the Business Day moves on', function () {
    // One day later B has been a Member for 31 days (Active) and D's Last Activity is 61 days ago (Inactive).
    expect(($this->countsOf)('JKT-01', '2026-12-16'))->toMatchArray(['newMembers' => 1, 'active' => 4, 'inactive' => 3, 'total' => 8]);
    // On 1 December A, B and C were New, D and E still Active, and F's purchases had not happened yet.
    expect(($this->countsOf)('JKT-01', '2026-12-01'))->toMatchArray(['newMembers' => 3, 'active' => 3, 'inactive' => 2, 'total' => 8]);
});

it('derives Last Activity from Member Sales at any Store, not only the Home Store', function () {
    $galih = collect(app(InactiveMembers::class)->paginate('2027-01-20')->items())
        ->first(fn (InactiveMemberRow $row): bool => $row->cardNo === 'CARD-G');

    expect($galih)
        ->lastPurchase->toBe('2026-11-20')
        ->lastActivity->toBe('2026-11-20')
        ->daysInactive->toBe(61);
    expect(($this->inactiveNames)())->not->toContain('Galih Siregar');
});

it('lists Inactive Members with their Last Activity, most recently active first', function () {
    $page = app(InactiveMembers::class)->paginate('2026-12-15');

    expect($page->total())->toBe(2);
    expect(collect($page->items())->map(fn (InactiveMemberRow $row): array => [$row->name, $row->homeStoreCode, $row->lastActivity, $row->lastPurchase, $row->daysInactive])->all())
        ->toBe([
            ['Eko Saputra', 'JKT-01', '2026-10-15', null, 61],
            ['Hadi Santoso', 'JKT-01', '2026-09-20', '2026-09-20', 86],
        ]);
});

it('searches the Inactive Member list by name, card number or phone digits, and narrows it to a Region or Store', function () {
    expect(($this->inactiveNames)(['search' => 'hadi']))->toBe(['Hadi Santoso']);
    expect(($this->inactiveNames)(['search' => 'card-h']))->toBe(['Hadi Santoso']);
    expect(($this->inactiveNames)(['search' => '0857-2210']))->toBe(['Eko Saputra']);
    expect(($this->inactiveNames)(['search' => '%']))->toBe([]);
    expect(($this->inactiveNames)(['search' => 'Budi']))->toBe([]);
    expect(($this->inactiveNames)(['storeId' => demoStore('JBR-01')->id]))->toBe([]);
    expect(($this->inactiveNames)(['regionId' => demoStore('JKT-01')->region_id]))->toBe(['Eko Saputra', 'Hadi Santoso']);
});

it('gives Member Share as Member Sales over Net Sales per Store, per Region and nationally', function () {
    $share = app(MemberShare::class)->handle('2026-12-15', '2026-12-15');

    // JKT-01 40k of 100k, JKT-02 0 of 50k, JBR-01 60k of 300k.
    expect($share->national)->toEqualWithDelta(100 / 450, 1e-9);
    expect([$share->nationalNetSales, $share->nationalMemberSales])->toBe([450_000, 100_000]);
    expect(collect($share->regions)->map(fn (MemberShareRow $row): array => [$row->name, $row->share])->all())->toEqual([
        ['Jabodetabek', 40 / 150],
        ['Jawa Barat', 0.2],
        ['Jawa Timur', null],
    ]);
    $stores = collect($share->stores)->keyBy('code');
    expect($stores['JKT-01'])->share->toEqualWithDelta(0.4, 1e-9)->netSales->toBe(100_000)->memberSales->toBe(40_000);
    expect($stores['JKT-02']->share)->toEqual(0.0);
    expect($stores['JTM-01']->share)->toBeNull();
});

it('keeps the national Member Share over every Store when narrowed to a Region', function () {
    $jawaBarat = Region::query()->where('name', 'Jawa Barat')->sole();

    $share = app(MemberShare::class)->handle('2026-12-15', '2026-12-15', regionId: $jawaBarat->id);

    expect($share->national)->toEqualWithDelta(100 / 450, 1e-9);
    expect(collect($share->regions)->pluck('name')->all())->toBe(['Jawa Barat']);
    expect(collect($share->stores)->pluck('code')->all())->toBe(['JBR-01', 'JBR-02', 'JBR-03']);
});

it('counts Member Sales over a range of Business Days', function () {
    $share = app(MemberShare::class)->handle('2026-11-20', '2026-12-15');

    // JKT-01: 40k - 10k (a Member's return) + 40k of 130k; JKT-02: 30k of 80k. H's 20 September sale is outside.
    $stores = collect($share->stores)->keyBy('code');
    expect([$stores['JKT-01']->memberSales, $stores['JKT-01']->netSales])->toBe([70_000, 130_000]);
    expect([$stores['JKT-02']->memberSales, $stores['JKT-02']->netSales])->toBe([30_000, 80_000]);
});
