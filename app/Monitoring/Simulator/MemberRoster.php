<?php

namespace App\Monitoring\Simulator;

use App\Monitoring\Actions\SeedDemoData;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\StoreSystem\MemberData;
use Carbon\CarbonImmutable;

/**
 * The simulated Store Systems' Members: about 220 per Store at the end of 2026 (about 2,000
 * across the 9 demo Stores), joining a few days apart since the start of 2024. Each Member is
 * generated from the Store code and an index, so a card number always has the same name,
 * phone and join date. Some Members stop shopping after a while (they become Inactive
 * Members), a few change their phone number later, and a small share of Member Sales happen
 * away from the Home Store. Ported from sentosamart-next (lib/simulator/members.ts).
 *
 * @phpstan-type SimulatedMember array{cardNo: string, name: string, joinDay: string, joinedAt: int, phone: string, phoneChange: array{at: int, phone: string}|null, lastShoppingDay: string|null}
 */
class MemberRoster
{
    /** Share of a Store's Member Sales made by Members of another Store. */
    public const float VISITING_SHARE = 0.08;

    /** The first Member of every Store joined on this day. */
    private const string FIRST_JOIN_DAY = '2024-01-01';

    /** Members are generated up to this day; later days simply have no new Members. */
    private const string LAST_JOIN_DAY = '2031-12-31';

    private const float LAPSE_SHARE = 0.25;

    private const float PHONE_CHANGE_SHARE = 0.06;

    private const array FIRST_NAMES = [
        'Siti', 'Agus', 'Made', 'Rudi', 'Nurul', 'Dewi', 'Budi', 'Putu', 'Rina', 'Joko', 'Wulan', 'Hendra',
        'Ayu', 'Bayu', 'Fitri', 'Andi', 'Lestari', 'Rizky', 'Indah', 'Eko', 'Ratna', 'Yusuf', 'Maya', 'Dimas',
        'Sari', 'Teguh', 'Nadia', 'Fajar', 'Wahyu', 'Citra', 'Arif', 'Yuni', 'Galih', 'Intan', 'Hadi', 'Mega',
    ];

    private const array LAST_NAMES = [
        'Rahmawati', 'Prasetyo', 'Lestari', 'Hartono', 'Hidayah', 'Santoso', 'Wijaya', 'Saputra', 'Kurniawan',
        'Susanti', 'Nugroho', 'Permata', 'Setiawan', 'Handayani', 'Gunawan', 'Pratama', 'Utami', 'Siregar',
        'Wibowo', 'Maharani', 'Firmansyah', 'Puspita', 'Hakim', 'Anggraini',
    ];

    private const array PHONE_PREFIXES = ['0812', '0813', '0821', '0822', '0838', '0852', '0857', '0877', '0878', '0896'];

    /**
     * @var array<string, list<SimulatedMember>>
     */
    private array $rosters = [];

    /**
     * @var array<string, list<string>>
     */
    private array $shoppers = [];

    /**
     * The Store's Members as of `$asOf` that joined or changed after `$since` (every Member when
     * `$since` is null), with their details as of `$asOf`.
     *
     * @return list<MemberData>
     */
    public function membersBetween(string $storeCode, ?CarbonImmutable $since, CarbonImmutable $asOf): array
    {
        $asOfTimestamp = $asOf->getTimestamp();
        $sinceTimestamp = $since?->getTimestamp() ?? PHP_INT_MIN;
        $members = [];

        foreach ($this->roster($storeCode) as $member) {
            if ($member['joinedAt'] > $asOfTimestamp) {
                break;
            }

            $change = $member['phoneChange'] !== null && $member['phoneChange']['at'] <= $asOfTimestamp
                ? $member['phoneChange']
                : null;

            if ($member['joinedAt'] <= $sinceTimestamp && ! ($change !== null && $change['at'] > $sinceTimestamp)) {
                continue;
            }

            $members[] = new MemberData(
                cardNo: $member['cardNo'],
                name: $member['name'],
                phone: $change['phone'] ?? $member['phone'],
                joinDate: $member['joinDay'],
                homeStoreCode: $storeCode,
            );
        }

        return $members;
    }

    /**
     * Card numbers of the Members who may shop on a Business Day: joined before it and not yet stopped.
     *
     * @return list<string>
     */
    public function shoppersOn(string $storeCode, string $day): array
    {
        return $this->shoppers["{$storeCode}|{$day}"] ??= array_values(array_map(
            fn (array $member): string => $member['cardNo'],
            array_filter(
                $this->roster($storeCode),
                fn (array $member): bool => $member['joinDay'] < $day
                    && ($member['lastShoppingDay'] === null || $day <= $member['lastShoppingDay']),
            ),
        ));
    }

    /**
     * Another demo Store, for a visiting Member; null when there is none.
     */
    public function otherStoreCode(string $storeCode, Random $random): ?string
    {
        $others = array_values(array_filter(SeedDemoData::storeCodes(), fn (string $code): bool => $code !== $storeCode));

        return $others === [] ? null : $others[$random->int(0, count($others) - 1)];
    }

    /**
     * Card numbers: `88`, four digits from the Store code, then the Member's number at that Store.
     */
    public static function cardNo(string $storeCode, int $index): string
    {
        return '88'.str_pad((string) (Random::hash("card|{$storeCode}") % 10_000), 4, '0', STR_PAD_LEFT)
            .str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Every Member a Store will ever register, in join order.
     *
     * @return list<SimulatedMember>
     */
    private function roster(string $storeCode): array
    {
        if (isset($this->rosters[$storeCode])) {
            return $this->rosters[$storeCode];
        }

        $random = Random::seeded("roster|{$storeCode}");
        // One new Member every 4.4–5.4 days: about 220 by the end of 2026.
        $interval = 4.4 + $random->next();
        $roster = [];

        for ($index = 0; ; $index++) {
            $joinDay = BusinessDay::addDays(self::FIRST_JOIN_DAY, (int) floor($index * $interval + $random->next() * $interval));

            if ($joinDay > self::LAST_JOIN_DAY) {
                break;
            }

            $roster[] = self::memberAt($storeCode, $index, $joinDay);
        }

        return $this->rosters[$storeCode] = $roster;
    }

    /**
     * @return SimulatedMember
     */
    private static function memberAt(string $storeCode, int $index, string $joinDay): array
    {
        $random = Random::seeded("member|{$storeCode}|{$index}");
        $name = self::FIRST_NAMES[$random->int(0, count(self::FIRST_NAMES) - 1)]
            .' '.self::LAST_NAMES[$random->int(0, count(self::LAST_NAMES) - 1)];
        $joinedAt = BusinessDay::startTimestamp($joinDay) + $random->int(8 * 3600, 21 * 3600 - 1);
        $phone = self::phoneNumber($random);
        $phoneChange = $random->chance(self::PHONE_CHANGE_SHARE)
            ? [
                'at' => BusinessDay::startTimestamp(BusinessDay::addDays($joinDay, $random->int(30, 900))) + 10 * 3600,
                'phone' => self::phoneNumber($random),
            ]
            : null;
        $lastShoppingDay = $random->chance(self::LAPSE_SHARE) ? BusinessDay::addDays($joinDay, $random->int(10, 420)) : null;

        return [
            'cardNo' => self::cardNo($storeCode, $index),
            'name' => $name,
            'joinDay' => $joinDay,
            'joinedAt' => $joinedAt,
            'phone' => $phone,
            'phoneChange' => $phoneChange,
            'lastShoppingDay' => $lastShoppingDay,
        ];
    }

    private static function phoneNumber(Random $random): string
    {
        $prefix = self::PHONE_PREFIXES[$random->int(0, count(self::PHONE_PREFIXES) - 1)];

        return $prefix.str_pad((string) $random->int(0, 99_999_999), 8, '0', STR_PAD_LEFT);
    }
}
