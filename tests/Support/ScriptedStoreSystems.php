<?php

namespace Tests\Support;

use App\Models\Store;
use App\Monitoring\Simulator\Simulator;
use App\Monitoring\StoreSystem\MemberData;
use App\Monitoring\StoreSystem\SaleLineData;
use App\Monitoring\StoreSystem\StockBatchData;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemResolver;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Store Systems that answer the contract from data a test writes down, for rules that need
 * exact Members and sales rather than the simulator's. Sale lines are windowed the way the
 * contract says; every Member is sent on every Member Pull (harmless, they are upserted); stock
 * is a list of Batches, or a closure that gives them as of the Pull's Reference Time.
 * Change `$stores` between Pulls to script what a Store System sends next.
 */
class ScriptedStoreSystems extends StoreSystemResolver
{
    /**
     * @param  array<string, array{members?: list<MemberData>, lines?: list<SaleLineData>, stock?: list<StockBatchData>|Closure(CarbonImmutable): list<StockBatchData>}>  $stores  By Store code.
     */
    public function __construct(public array $stores = [])
    {
        parent::__construct(app(Simulator::class));
    }

    public function for(Store $store): StoreSystem
    {
        $scripts = $this;

        return new class($scripts, $store->code) implements StoreSystem
        {
            public function __construct(private readonly ScriptedStoreSystems $scripts, private readonly string $code) {}

            public function salesLines(CarbonImmutable $since, CarbonImmutable $asOf, ?CarbonImmutable $until = null): array
            {
                $end = ($until ?? $asOf)->min($asOf);

                return array_values(array_filter(
                    $this->scripts->stores[$this->code]['lines'] ?? [],
                    fn (SaleLineData $line): bool => $line->time->greaterThan($since) && $line->time->lessThanOrEqualTo($end),
                ));
            }

            public function dailyTotals(string $from, string $to, CarbonImmutable $asOf): array
            {
                return [];
            }

            public function stock(CarbonImmutable $asOf): array
            {
                $stock = $this->scripts->stores[$this->code]['stock'] ?? [];

                return $stock instanceof Closure ? $stock($asOf) : $stock;
            }

            public function members(?CarbonImmutable $since, CarbonImmutable $asOf): array
            {
                return $this->scripts->stores[$this->code]['members'] ?? [];
            }
        };
    }
}
