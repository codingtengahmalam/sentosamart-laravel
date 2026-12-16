<?php

namespace App\Models;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportFrequency;
use App\Enums\StoreStatus;
use App\Monitoring\Reads\ReportCoverage;
use App\Monitoring\Rules\BusinessDay;
use App\Monitoring\Rules\ReportSchedule;
use Carbon\CarbonImmutable;
use Database\Factories\ScheduledReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A Scheduled Report (glossary): a Report of a Report Coverage emailed to chosen users every
 * day, week or month. Each run creates one Report Delivery per period. Deleting it keeps its
 * deliveries, under the name it had.
 *
 * @property int $id
 * @property string $name
 * @property ReportFrequency $frequency
 * @property ReportCoverageKind $coverage_kind
 * @property int|null $region_id The Region of a Region Coverage.
 * @property int|null $store_id The Store of a Store Coverage.
 * @property int|null $created_by The BI Lead who created it.
 * @property bool $is_active An inactive Scheduled Report is never due.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Region|null $region
 * @property-read Store|null $store
 * @property-read User|null $creator
 * @property-read Collection<int, User> $recipients
 * @property-read Collection<int, ReportDelivery> $deliveries
 */
#[Fillable(['name', 'frequency', 'coverage_kind', 'region_id', 'store_id', 'created_by', 'is_active'])]
class ScheduledReport extends Model
{
    /** @use HasFactory<ScheduledReportFactory> */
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * The Report Coverage each delivery summarises.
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
     * The 07:00 WIB run that sends it next, from an instant on; null when it is inactive or
     * its Store is Deactivated.
     */
    public function nextRunAt(CarbonImmutable $at): ?CarbonImmutable
    {
        if (! $this->is_active || ($this->coverage_kind === ReportCoverageKind::Store && $this->store?->status === StoreStatus::Deactivated)) {
            return null;
        }

        return BusinessDay::start(ReportSchedule::nextRunDay($this->frequency, $at))->setTimeFromTimeString(ReportSchedule::RUN_TIME);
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'scheduled_report_recipients');
    }

    /**
     * @return HasMany<ReportDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(ReportDelivery::class);
    }
}
