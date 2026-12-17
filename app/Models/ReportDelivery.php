<?php

namespace App\Models;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportDeliveryStatus;
use App\Enums\ReportFrequency;
use App\Monitoring\Reads\ReportCoverage;
use App\Monitoring\Rules\BusinessDay;
use App\Support\Format;
use Database\Factories\ReportDeliveryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A Report Delivery (glossary): one Scheduled Report's email for one period, created by the
 * run that found it due and sent by a queued job. There is one per Scheduled Report and
 * period, so a period is never sent twice. It keeps the Report's name, frequency, Coverage
 * and recipients as they were when it was created, so it stays readable when the Scheduled
 * Report changes or is deleted.
 *
 * @property int $id
 * @property int|null $scheduled_report_id Null once the Scheduled Report is deleted.
 * @property string $report_name
 * @property ReportFrequency $frequency
 * @property ReportCoverageKind $coverage_kind
 * @property int|null $region_id
 * @property int|null $store_id
 * @property string $period_from First Business Day covered (Y-m-d).
 * @property string $period_to Last Business Day covered (Y-m-d), included.
 * @property Carbon $reference_time The Reference Time of the run that created it; the Report is made at it.
 * @property list<array{id: int, name: string, email: string}> $recipients
 * @property ReportDeliveryStatus $status
 * @property int $attempts Sending tries so far.
 * @property string|null $error Why the last try failed.
 * @property Carbon|null $sent_at
 * @property Carbon|null $failed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ScheduledReport|null $scheduledReport
 * @property-read Region|null $region
 * @property-read Store|null $store
 */
#[Fillable([
    'scheduled_report_id', 'report_name', 'frequency', 'coverage_kind', 'region_id', 'store_id',
    'period_from', 'period_to', 'reference_time', 'recipients', 'status', 'attempts', 'error', 'sent_at', 'failed_at',
])]
class ReportDelivery extends Model
{
    /** @use HasFactory<ReportDeliveryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency' => ReportFrequency::class,
            'coverage_kind' => ReportCoverageKind::class,
            'reference_time' => 'datetime',
            'recipients' => 'array',
            'status' => ReportDeliveryStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * The Report Coverage the delivery summarises.
     */
    public function coverage(): ReportCoverage
    {
        return match ($this->coverage_kind) {
            ReportCoverageKind::AllStores => ReportCoverage::allStores(),
            ReportCoverageKind::Region => ReportCoverage::region($this->region),
            ReportCoverageKind::Store => ReportCoverage::store($this->store),
        };
    }

    /**
     * The period as a sentence: "Sabtu, 12 Desember 2026" for a day, "7 sampai 13 Desember
     * 2026" for a week or a month.
     */
    public function periodLabel(): string
    {
        if ($this->period_from === $this->period_to) {
            return Format::date(BusinessDay::start($this->period_from), long: true);
        }

        return Format::dateRange(BusinessDay::start($this->period_from), BusinessDay::start($this->period_to));
    }

    /**
     * The period, short: "Sabtu 12 Des 2026", "7 sampai 13 Des 2026".
     */
    public function shortPeriodLabel(): string
    {
        $from = BusinessDay::start($this->period_from);

        if ($this->period_from === $this->period_to) {
            return Format::weekday($from).' '.Format::date($from);
        }

        return Format::dateRange($from, BusinessDay::start($this->period_to), long: false);
    }

    /**
     * @return BelongsTo<ScheduledReport, $this>
     */
    public function scheduledReport(): BelongsTo
    {
        return $this->belongsTo(ScheduledReport::class);
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
