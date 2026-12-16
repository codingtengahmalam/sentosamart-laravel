<?php

namespace App\Monitoring\Actions;

use App\Enums\PullKind;
use App\Jobs\PullStoreData;
use App\Models\Store;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;

/**
 * Starts a Pull of a kind at a Reference Time as a job batch of one queued job per Store: one
 * Store, or every active Store. A failing Store doesn't stop the others, and the batch shows
 * the run's progress: it keeps the kind, Reference Time and Store ids in its options, and each
 * job tags its recorded Pull with the batch id (Reads\PullBatchProgress).
 */
class DispatchPullBatch
{
    public function handle(PullKind $kind, CarbonImmutable $referenceTime, ?Store $store = null): Batch
    {
        $stores = $store !== null
            ? collect([$store])
            : Store::query()->active()->orderBy('code')->get();

        return Bus::batch($stores->map(fn (Store $store): PullStoreData => new PullStoreData($store, $kind, $referenceTime))->all())
            ->name(self::batchName($kind, $referenceTime))
            ->withOption('kind', $kind->value)
            ->withOption('reference_time', $referenceTime->toIso8601String())
            ->withOption('store_ids', $stores->pluck('id')->all())
            ->allowFailures()
            ->dispatch();
    }

    /**
     * e.g. "pull-sales 2026-12-15T10:00:00+07:00".
     */
    public static function batchName(PullKind $kind, CarbonImmutable $referenceTime): string
    {
        return "pull-{$kind->value} {$referenceTime->toIso8601String()}";
    }
}
