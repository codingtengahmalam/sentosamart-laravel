<?php

namespace App\Monitoring\Reads;

use App\Enums\SalesBaseline;
use App\Models\Store;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\SalesDrop;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Net Sales (glossary) from pulled sale lines, the one definition every sales figure uses: the
 * plain sum of the lines' net amounts, where returns and voids are negative. A transaction is
 * one with at least one sale line (a return-only transaction is not), counted per Store.
 *
 * - The SQL aggregates (`sum()`, `memberSum()`, `isTransaction()`, ...) work over `sale_lines`.
 * - `linesBetween()` and `linesUpToTimeOfDay()` select the lines of whole or partial Business
 *   Days for simple per-day sums (daily totals, the Sales Drop check, Member Share).
 * - `windows()` and `totals()` sum a period and its baseline per Store, Region, product, hour
 *   or category for the sales dashboards, in one query.
 */
class NetSales
{
    /** The sums of a NetSales::totals() record. */
    public const array TOTALS = [
        'net_sales', 'transactions', 'member_net_sales', 'member_transactions', 'quantity',
        'comparable_net_sales', 'comparable_transactions', 'comparable_member_net_sales', 'comparable_member_transactions',
        'baseline_net_sales', 'baseline_transactions', 'baseline_member_net_sales', 'baseline_member_transactions',
        'line_count',
    ];

    public function __construct(private readonly WeekdayBaseline $weekdayBaseline) {}

    /**
     * Net Sales of the selected lines (that meet `$condition`), in whole Rupiah.
     */
    public static function sum(?string $condition = null): string
    {
        return 'coalesce(sum(sale_lines.net_amount)'.self::filter($condition).', 0)';
    }

    /**
     * Net Sales of the selected Member Sales (lines with a member card; a Member's returns and
     * voids count against them).
     */
    public static function memberSum(?string $condition = null): string
    {
        return self::sum(self::both('sale_lines.member_card_no is not null', $condition));
    }

    /**
     * Whether the selected lines of one transaction make it a transaction: at least one sale
     * line (a return or a void alone doesn't).
     */
    public static function isTransaction(): string
    {
        return "bool_or(sale_lines.type = 'sale')";
    }

    /**
     * Whether the selected lines of one transaction make it a Member's transaction: at least
     * one sale line with a member card.
     */
    public static function isMemberTransaction(): string
    {
        return "bool_or(sale_lines.type = 'sale' and sale_lines.member_card_no is not null)";
    }

    /**
     * The sale lines of the Business Days from..to, both included, sold up to an instant
     * (included) when one is given.
     */
    public static function linesBetween(string $from, string $to, ?CarbonImmutable $upTo = null): Builder
    {
        return DB::table('sale_lines')
            ->whereBetween('sale_lines.business_day', [$from, $to])
            ->when($upTo, fn (Builder $query) => $query->where('sale_lines.sold_at', '<=', $upTo));
    }

    /**
     * The sale lines of each of the Business Days from 00:00 WIB up to the same time of day
     * (included).
     *
     * @param  list<string>  $days
     */
    public static function linesUpToTimeOfDay(array $days, int $secondsIntoDay): Builder
    {
        return DB::table('sale_lines')
            ->whereIn('sale_lines.business_day', $days)
            ->where(function (Builder $query) use ($days, $secondsIntoDay): void {
                foreach ($days as $day) {
                    $start = BusinessDay::start($day);
                    $query->orWhereBetween('sale_lines.sold_at', [$start, $start->addSeconds($secondsIntoDay)]);
                }
            });
    }

    /**
     * The Stores a sales read covers (every Store, one Region's, or one Store) and their
     * windows. A live period leaves Deactivated Stores out (but a Report's); a past one keeps them, and the
     * reads drop those that sold nothing in the windows. Today is compared per Store
     * with its weekday baseline up to the same time of day (or whole baseline days, for the
     * hourly average line); other periods with the previous period of the same length.
     */
    public function windows(SalesPeriod $period, ?int $regionId = null, ?int $storeId = null, bool $wholeBaselineDays = false): SalesWindows
    {
        $storeIds = Store::query()
            ->when($period->leavesOutDeactivatedStores(), fn (EloquentBuilder $query) => $query->active())
            ->when($regionId, fn (EloquentBuilder $query) => $query->where('region_id', $regionId))
            ->when($storeId, fn (EloquentBuilder $query) => $query->whereKey($storeId))
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $baseWindows = [];

        if ($period->baseline() === SalesBaseline::WeekdayAverage) {
            $baselines = $this->weekdayBaseline->forStores($storeIds, $period->today);
            $secondsIntoDay = BusinessDay::secondsIntoDay($period->referenceTime);
            $comparableStoreIds = array_values(array_intersect($storeIds, array_keys($baselines)));
            $baselineDayCount = SalesDrop::BASELINE_DAYS;

            foreach ($baselines as $id => $days) {
                foreach ($days as $day) {
                    $upTo = $wholeBaselineDays ? null : BusinessDay::start($day)->addSeconds($secondsIntoDay);
                    $baseWindows[] = self::window($id, SalesWindows::BASE, $day, $day, $upTo, true);
                }
            }
        } else {
            $previous = $period->previous();
            $comparableStoreIds = $storeIds;
            $baselineDayCount = 1;

            foreach ($storeIds as $id) {
                $baseWindows[] = self::window($id, SalesWindows::BASE, $previous['from'], $previous['to'], $previous['upTo'], true);
            }
        }

        $currentWindows = array_map(
            fn (int $id): array => self::window($id, SalesWindows::CURRENT, $period->from, $period->to, $period->upTo(), in_array($id, $comparableStoreIds, true)),
            $storeIds,
        );

        return new SalesWindows($period, $storeIds, $comparableStoreIds, $baselineDayCount, [...$currentWindows, ...$baseWindows]);
    }

    /**
     * The sums of the windows' sale lines per group, in one query:
     * - `net_sales`, `transactions`, `member_net_sales`, `member_transactions`, `quantity`: the period;
     * - the same with `comparable_`: the period, of the Stores that have a baseline;
     * - the same with `baseline_` (but quantity): the baseline windows added up (divide by `baselineDayCount` for one);
     * - `line_count`: sale lines in any window.
     *
     * Lines are first summed per transaction, so transactions are counted without a
     * `count(distinct)` (which sorts every line). Only the windows' Business Days are read, so
     * today's figures use the indexes on `business_day`.
     *
     * @param  array<string, string>  $groups  SQL expressions over `sale_lines` to group by, by column alias.
     */
    public static function totals(SalesWindows $windows, array $groups = []): Builder
    {
        $rows = $windows->windows !== []
            ? $windows->windows
            : [['storeId' => null, 'kind' => null, 'from' => null, 'to' => null, 'upTo' => null, 'comparable' => false]];
        $values = implode(', ', array_fill(0, count($rows), '(?::bigint, ?::text, ?::date, ?::date, ?::timestamptz, ?::boolean)'));
        $bindings = array_merge(...array_map(
            fn (array $row): array => [$row['storeId'], $row['kind'], $row['from'], $row['to'], $row['upTo'], $row['comparable'] ? 'true' : 'false'],
            $rows,
        ));
        $days = collect($windows->windows)
            ->flatMap(fn (array $window): array => BusinessDay::between($window['from'], $window['to']))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $transactions = DB::table('sale_lines')
            ->joinSub(
                DB::query()->fromRaw("(values {$values}) as w(store_id, kind, from_day, to_day, up_to, comparable)", $bindings),
                'w',
                fn (JoinClause $join) => $join->on('sale_lines.store_id', '=', 'w.store_id')
                    ->on('sale_lines.business_day', '>=', 'w.from_day')
                    ->on('sale_lines.business_day', '<=', 'w.to_day')
                    ->whereRaw('(w.up_to is null or sale_lines.sold_at <= w.up_to)'),
            )
            ->whereRaw('sale_lines.business_day = any(?::date[])', ['{'.implode(',', $days).'}']);

        foreach ($groups as $alias => $expression) {
            $transactions->selectRaw("{$expression} as {$alias}")->groupByRaw($expression);
        }

        $transactions->addSelect(['w.kind', 'w.comparable'])
            ->selectRaw(self::sum().' as net_sales')
            ->selectRaw(self::memberSum().' as member_net_sales')
            ->selectRaw(self::isTransaction().' as is_transaction')
            ->selectRaw(self::isMemberTransaction().' as is_member_transaction')
            ->selectRaw('sum(sale_lines.quantity) as quantity')
            ->selectRaw('count(*) as line_count')
            ->groupBy('w.kind', 'w.comparable', 'sale_lines.store_id', 'sale_lines.transaction_no');

        $query = DB::query()->fromSub($transactions, 'transactions');

        foreach (array_keys($groups) as $alias) {
            $query->addSelect("transactions.{$alias}")->groupBy("transactions.{$alias}");
        }

        $current = "transactions.kind = '".SalesWindows::CURRENT."'";
        $conditions = [
            '' => $current,
            'comparable_' => "{$current} and transactions.comparable",
            'baseline_' => "transactions.kind = '".SalesWindows::BASE."'",
        ];

        foreach ($conditions as $prefix => $condition) {
            $query->selectRaw("coalesce(sum(transactions.net_sales) filter (where {$condition}), 0) as {$prefix}net_sales")
                ->selectRaw("count(*) filter (where {$condition} and transactions.is_transaction) as {$prefix}transactions")
                ->selectRaw("coalesce(sum(transactions.member_net_sales) filter (where {$condition}), 0) as {$prefix}member_net_sales")
                ->selectRaw("count(*) filter (where {$condition} and transactions.is_member_transaction) as {$prefix}member_transactions");
        }

        return $query
            ->selectRaw("coalesce(sum(transactions.quantity) filter (where {$current}), 0) as quantity")
            ->selectRaw('sum(transactions.line_count) as line_count');
    }

    /**
     * A PostgreSQL array literal of ids, for `= any(?::bigint[])`.
     *
     * @param  list<int>  $ids
     */
    public static function idArray(array $ids): string
    {
        return '{'.implode(',', $ids).'}';
    }

    /**
     * @return array{storeId: int, kind: string, from: string, to: string, upTo: CarbonImmutable|null, comparable: bool}
     */
    private static function window(int $storeId, string $kind, string $from, string $to, ?CarbonImmutable $upTo, bool $comparable): array
    {
        return ['storeId' => $storeId, 'kind' => $kind, 'from' => $from, 'to' => $to, 'upTo' => $upTo, 'comparable' => $comparable];
    }

    private static function filter(?string $condition): string
    {
        return $condition === null ? '' : " filter (where {$condition})";
    }

    private static function both(string $condition, ?string $other): string
    {
        return $other === null ? $condition : "{$condition} and {$other}";
    }
}
