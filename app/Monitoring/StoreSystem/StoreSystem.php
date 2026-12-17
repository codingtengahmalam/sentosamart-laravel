<?php

namespace App\Monitoring\StoreSystem;

use Carbon\CarbonImmutable;

/**
 * The contract every Store System exposes to monitoring (ADR 0003). Monitoring only reads.
 * Every request carries the Reference Time as `asOf`; a real Store System may ignore it, the
 * simulator treats it as "now". Implemented over HTTP (HttpStoreSystem) and in-process by the
 * simulator (SimulatedStoreSystem). Every method throws StoreSystemException when the Store
 * System answers with an error, can't be reached or breaks the contract.
 *
 * HTTP shape, relative to the Store's Store System address, JSON, with
 * `Authorization: Bearer <access token>`:
 * - `GET /sales?since=<ISO>&until=<ISO>&asOf=<ISO>` → `{"lines": [SaleLineData]}`
 * - `GET /sales/daily?from=<Y-m-d>&to=<Y-m-d>&asOf=<ISO>` → `{"days": [DailyNetSalesData]}`
 * - `GET /stock?asOf=<ISO>` → `{"batches": [StockBatchData]}`
 * - `GET /members?since=<ISO>&asOf=<ISO>` → `{"members": [MemberData]}` (`since` left out for every Member)
 */
interface StoreSystem
{
    /**
     * Sale lines with time after `$since` and up to `$until` (default `$asOf`), never after
     * `$asOf`. `$until` lets monitoring fetch a long history in pieces; a Store System that
     * ignores it returns more lines, which is harmless because lines are upserted.
     *
     * @return list<SaleLineData>
     */
    public function salesLines(CarbonImmutable $since, CarbonImmutable $asOf, ?CarbonImmutable $until = null): array;

    /**
     * The Store System's own Net Sales total per Business Day from `$from` to `$to` (Y-m-d),
     * counting lines up to `$asOf`. Days after `$asOf` are left out.
     *
     * @return list<DailyNetSalesData>
     */
    public function dailyTotals(string $from, string $to, CarbonImmutable $asOf): array;

    /**
     * Current stock per Batch as of `$asOf`. A product with no stock may be listed with
     * quantity 0 or left out.
     *
     * @return list<StockBatchData>
     */
    public function stock(CarbonImmutable $asOf): array;

    /**
     * Members registered at this Store added or changed after `$since`, or every Member when
     * `$since` is null, with their details as of `$asOf`.
     *
     * @return list<MemberData>
     */
    public function members(?CarbonImmutable $since, CarbonImmutable $asOf): array;
}
