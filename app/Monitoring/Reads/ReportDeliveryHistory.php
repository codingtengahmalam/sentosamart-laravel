<?php

namespace App\Monitoring\Reads;

use App\Enums\ReportDeliveryStatus;
use App\Models\ReportDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * "Riwayat pengiriman": Report Deliveries, sent, failed or still queued, newest run first.
 */
class ReportDeliveryHistory
{
    /**
     * @return Builder<ReportDelivery>
     */
    public function query(): Builder
    {
        return ReportDelivery::query()
            ->with(['region', 'store'])
            ->orderByDesc('reference_time')
            ->orderByDesc('id');
    }

    /**
     * @return LengthAwarePaginator<int, ReportDelivery>
     */
    public function paginate(int $perPage, int $page = 1): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage, page: $page);
    }

    /**
     * The newest deliveries.
     *
     * @return Collection<int, ReportDelivery>
     */
    public function recent(int $limit): Collection
    {
        return $this->query()->limit($limit)->get();
    }

    /**
     * How many deliveries run in [from, to) were sent, of how many finished (sent or Failed).
     *
     * @return array{sent: int, finished: int}
     */
    public function sentCount(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $counts = ReportDelivery::query()
            ->where('reference_time', '>=', $from)
            ->where('reference_time', '<', $to)
            ->whereIn('status', [ReportDeliveryStatus::Sent, ReportDeliveryStatus::Failed])
            ->selectRaw('count(*) as finished, count(*) filter (where status = ?) as sent', [ReportDeliveryStatus::Sent->value])
            ->first();

        return ['sent' => (int) $counts->sent, 'finished' => (int) $counts->finished];
    }
}
