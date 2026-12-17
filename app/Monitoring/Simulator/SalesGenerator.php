<?php

namespace App\Monitoring\Simulator;

use App\Enums\SaleLineType;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\StoreSystem\DailyNetSalesData;
use App\Monitoring\StoreSystem\SaleLineData;
use Carbon\CarbonImmutable;

/**
 * The simulated Store Systems' sales, generated deterministically from the Store code and the
 * Business Day, so the same demo can be shown twice. About 200 transactions a day of about 3
 * lines each, in opening hours with a morning bump and an evening peak, from the about 150
 * Carried Products of the Store. Ported from sentosamart-next (lib/simulator/generator.ts).
 *
 * @phpstan-type StoreProfile array{baseTransactions: int, carriedProductCodes: list<string>}
 * @phpstan-type SalesDrop array{businessDay: string, multiplier: float}
 */
class SalesGenerator
{
    /** Lines per transaction, 1 to 5, averaging 3. */
    public const array LINE_COUNT_WEIGHTS = [15, 20, 30, 20, 15];

    /** Share of each opening hour (07:00–21:59 WIB) in a day's transactions. */
    private const array HOURLY_CURVE = [3, 4, 5, 6, 7, 8, 7, 6, 6, 7, 9, 11, 10, 7, 4];

    private const int OPENING_HOUR = 7;

    /** Sunday … Saturday. */
    private const array WEEKDAY_FACTOR = [1.25, 0.95, 0.95, 0.95, 1, 1.1, 1.25];

    private const float MEMBER_SHARE = 0.4;

    private const float RETURN_SHARE = 0.015;

    private const float VOID_SHARE = 0.03;

    private const float CARRIED_SHARE = 0.75;

    /**
     * @var array<string, StoreProfile>
     */
    private array $profiles = [];

    /**
     * @param  float  $scale  Multiplies the number of transactions a day (1 is about 200).
     */
    public function __construct(
        private readonly SimulatedCatalog $catalog,
        private readonly MemberRoster $members,
        private readonly float $scale = 1.0,
    ) {}

    public function scale(): float
    {
        return $this->scale;
    }

    /**
     * The Store's profile: its usual number of transactions and its about 150 Carried Products.
     *
     * @return StoreProfile
     */
    public function profile(string $storeCode): array
    {
        if (isset($this->profiles[$storeCode])) {
            return $this->profiles[$storeCode];
        }

        $random = Random::seeded("store|{$storeCode}");
        $baseTransactions = $random->int(170, 230);
        $codes = $this->catalog->codes();
        $carried = array_slice($random->shuffled($codes), 0, (int) round(count($codes) * self::CARRIED_SHARE));
        sort($carried, SORT_STRING);

        return $this->profiles[$storeCode] = ['baseTransactions' => $baseTransactions, 'carriedProductCodes' => $carried];
    }

    /**
     * Every sale line of one Store on one Business Day, in time order: sales, returns and voids
     * (a line that cancels an earlier line of the same transaction). Under a sales drop on that
     * day, only `multiplier` of the transactions happen; the rest are unchanged.
     *
     * @param  SalesDrop|null  $salesDrop
     * @return list<SaleLineData>
     */
    public function salesOfDay(string $storeCode, string $day, ?array $salesDrop = null): array
    {
        $profile = $this->profile($storeCode);
        $carried = $profile['carriedProductCodes'];

        if ($carried === []) {
            return [];
        }

        $random = Random::seeded("sales|{$storeCode}|{$day}");
        $noise = 0.9 + $random->next() * 0.2;
        $count = max(1, (int) round($profile['baseTransactions'] * self::WEEKDAY_FACTOR[BusinessDay::weekday($day)] * $noise * $this->scale));
        $dayStart = BusinessDay::startTimestamp($day);

        $times = [];
        for ($index = 0; $index < $count; $index++) {
            $hour = self::OPENING_HOUR + $random->weighted(self::HOURLY_CURVE);
            $times[] = $dayStart + $hour * 3600 + $random->int(0, 3599);
        }
        sort($times);

        $compactDay = str_replace('-', '', $day);
        $lastCarried = count($carried) - 1;
        $lines = [];

        foreach ($times as $index => $timestamp) {
            $transactionNo = sprintf('%s-%s-%04d', $storeCode, $compactDay, $index + 1);
            $time = CarbonImmutable::createFromTimestamp($timestamp, BusinessDay::TIMEZONE);
            $memberCardNo = $random->chance(self::MEMBER_SHARE) ? $this->memberOf($storeCode, $day, $transactionNo, $random) : null;

            if ($random->chance(self::RETURN_SHARE)) {
                $productCode = $carried[$random->int(0, $lastCarried)];
                $lines[] = new SaleLineData($transactionNo, 1, $time, SaleLineType::Return, $productCode, -1, -$this->catalog->price($productCode), $memberCardNo);

                continue;
            }

            $lineCount = 1 + $random->weighted(self::LINE_COUNT_WEIGHTS);
            $sold = [];
            for ($lineNo = 1; $lineNo <= $lineCount; $lineNo++) {
                $productCode = $carried[$random->int(0, $lastCarried)];
                $quantity = $random->chance(0.8) ? 1 : $random->int(2, 3);
                $discounted = $random->chance(0.1);
                $gross = $this->catalog->price($productCode) * $quantity;
                $netAmount = $discounted ? (int) round($gross * 0.9 / 100) * 100 : $gross;
                $sold[] = new SaleLineData($transactionNo, $lineNo, $time, SaleLineType::Sale, $productCode, $quantity, $netAmount, $memberCardNo);
            }
            array_push($lines, ...$sold);

            if ($random->chance(self::VOID_SHARE)) {
                $voided = $sold[$random->int(0, count($sold) - 1)];
                $lines[] = new SaleLineData($transactionNo, count($sold) + 1, $time, SaleLineType::Void, $voided->productCode, -$voided->quantity, -$voided->netAmount, $memberCardNo);
            }
        }

        if ($salesDrop === null || $salesDrop['businessDay'] !== $day || $salesDrop['multiplier'] >= 1) {
            return $lines;
        }

        return array_values(array_filter(
            $lines,
            fn (SaleLineData $line): bool => Random::seeded("drop|{$line->transactionNo}")->next() < $salesDrop['multiplier'],
        ));
    }

    /**
     * Sale lines with time after `$since` and up to `$until`, never after `$asOf` ("now").
     *
     * @param  SalesDrop|null  $salesDrop
     * @return list<SaleLineData>
     */
    public function salesBetween(string $storeCode, CarbonImmutable $since, CarbonImmutable $until, CarbonImmutable $asOf, ?array $salesDrop = null): array
    {
        $start = $since->getTimestamp();
        $end = min($until->getTimestamp(), $asOf->getTimestamp());

        if ($end <= $start) {
            return [];
        }

        $lines = [];
        foreach (BusinessDay::between(BusinessDay::ofTimestamp($start), BusinessDay::ofTimestamp($end)) as $day) {
            foreach ($this->salesOfDay($storeCode, $day, $salesDrop) as $line) {
                $time = $line->time->getTimestamp();

                if ($time > $start && $time <= $end) {
                    $lines[] = $line;
                }
            }
        }

        return $lines;
    }

    /**
     * The Store's own Net Sales total per Business Day from `$from` to `$to`, counting lines up
     * to `$asOf`. Days after `$asOf` are left out.
     *
     * @param  SalesDrop|null  $salesDrop
     * @return list<DailyNetSalesData>
     */
    public function dailyTotals(string $storeCode, string $from, string $to, CarbonImmutable $asOf, ?array $salesDrop = null): array
    {
        $asOfTimestamp = $asOf->getTimestamp();
        $lastDay = min(BusinessDay::of($asOf), $to);

        if ($lastDay < $from) {
            return [];
        }

        return array_map(function (string $day) use ($storeCode, $asOfTimestamp, $salesDrop): DailyNetSalesData {
            $netSales = 0;

            foreach ($this->salesOfDay($storeCode, $day, $salesDrop) as $line) {
                if ($line->time->getTimestamp() <= $asOfTimestamp) {
                    $netSales += $line->netAmount;
                }
            }

            return new DailyNetSalesData($day, $netSales);
        }, BusinessDay::between($from, $lastDay));
    }

    /**
     * The card of a Member shopping in a transaction: usually one of the Store's own Members,
     * sometimes a Member of another Store. Null before any Member could shop. The visit draw
     * has its own seed so it leaves the day's stream alone.
     */
    private function memberOf(string $storeCode, string $day, string $transactionNo, Random $random): ?string
    {
        $pick = $random->next();
        $visit = Random::seeded("visit|{$transactionNo}");
        $homeStore = $visit->chance(MemberRoster::VISITING_SHARE)
            ? ($this->members->otherStoreCode($storeCode, $visit) ?? $storeCode)
            : $storeCode;
        $shoppers = $this->members->shoppersOn($homeStore, $day);

        return $shoppers === [] ? null : $shoppers[(int) floor($pick * count($shoppers))];
    }
}
