<?php

namespace App\Monitoring\Reads;

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Models\Pull;
use App\Models\Store;
use App\Monitoring\Actions\PullResult;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;

/**
 * The progress of a Pull job batch (DispatchPullBatch), for Kontrol demo while it polls: the
 * batch's counts and each Store's result so far. A Store's result is the Pull its job recorded,
 * tagged with the batch id; a Skipped or Locked outcome records no Pull, so the job remembers
 * it in the cache for a day instead. A Store with neither is still waiting; once the batch is
 * done, its job failed without recording a Pull.
 */
class PullBatchProgress
{
    private const int REMEMBER_SECONDS = 86_400;

    public function handle(string $batchId): ?PullBatchProgressData
    {
        $batch = Bus::findBatch($batchId);

        if ($batch === null || ! isset($batch->options['kind'], $batch->options['reference_time'], $batch->options['store_ids'])) {
            return null;
        }

        $pulls = Pull::query()->where('batch_id', $batchId)->get()->keyBy('store_id');
        $done = $batch->finished() || $batch->cancelled();

        $rows = Store::query()
            ->whereKey($batch->options['store_ids'])
            ->orderBy('code')
            ->get()
            ->map(function (Store $store) use ($batchId, $pulls, $done): PullBatchRow {
                $pull = $pulls->get($store->id);

                if ($pull !== null) {
                    return new PullBatchRow($store, $pull->outcome, $pull->record_count, $pull->error);
                }

                $unrecorded = Cache::get(self::cacheKey($batchId, $store->id));

                if (is_array($unrecorded)) {
                    return new PullBatchRow($store, PullOutcome::from($unrecorded['outcome']), error: $unrecorded['error']);
                }

                return $done
                    ? new PullBatchRow($store, PullOutcome::Failed, error: 'Job tarikan gagal sebelum hasilnya tercatat')
                    : new PullBatchRow($store, null);
            })
            ->values()
            ->all();

        return new PullBatchProgressData(
            $batch->id,
            PullKind::from($batch->options['kind']),
            CarbonImmutable::parse($batch->options['reference_time'])->setTimezone(BusinessDay::TIMEZONE),
            $batch->totalJobs,
            $batch->processedJobs(),
            $batch->failedJobs,
            $done,
            ! $done && $batch->processedJobs() === 0 && $batch->failedJobs === 0,
            $rows,
        );
    }

    /**
     * Remembers a job's Skipped or Locked outcome, which records no Pull, for its batch.
     */
    public static function rememberUnrecorded(string $batchId, PullResult $result): void
    {
        Cache::put(
            self::cacheKey($batchId, $result->store->id),
            ['outcome' => $result->outcome->value, 'error' => $result->error],
            self::REMEMBER_SECONDS,
        );
    }

    private static function cacheKey(string $batchId, int $storeId): string
    {
        return "monitoring:pull-batch:{$batchId}:{$storeId}";
    }
}
