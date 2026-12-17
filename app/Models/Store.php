<?php

namespace App\Models;

use App\Enums\PullKind;
use App\Enums\StoreStatus;
use Carbon\CarbonImmutable;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A Sentosa Mart outlet with its own Store System. Its Region is locked from the first
 * successful Pull ($connected_at), and a Deactivated Store keeps its history.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $address
 * @property int $region_id
 * @property StoreStatus $status
 * @property string $store_system_url
 * @property string $access_token
 * @property Carbon|null $connected_at
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $last_sales_pull_at Reference Time of the last successful sales Pull.
 * @property Carbon|null $last_stock_pull_at Reference Time of the last successful stock Pull.
 * @property Carbon|null $last_members_pull_at Reference Time of the last successful Member Pull.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Region $region
 */
#[Fillable(['code', 'name', 'address', 'region_id', 'store_system_url', 'access_token'])]
#[Hidden(['access_token'])]
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'not_connected',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'access_token' => 'encrypted',
            'connected_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'last_sales_pull_at' => 'datetime',
            'last_stock_pull_at' => 'datetime',
            'last_members_pull_at' => 'datetime',
        ];
    }

    /**
     * Stores that are monitored: every Store that is not Deactivated.
     *
     * @param  Builder<Store>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', '!=', StoreStatus::Deactivated);
    }

    /**
     * Whether the Store's Region can no longer change: from its first successful Pull on.
     */
    public function isRegionLocked(): bool
    {
        return $this->connected_at !== null;
    }

    /**
     * Whether an Admin may still move the Store to another Region: only while it is a Not
     * Connected Store (ADR 0002).
     */
    public function canChangeRegion(): bool
    {
        return $this->status === StoreStatus::NotConnected && ! $this->isRegionLocked();
    }

    /**
     * The Reference Time of the Store's last successful Pull of a kind, or null if it never had one.
     */
    public function lastSuccessfulPullAt(PullKind $kind): ?CarbonImmutable
    {
        $value = $this->getAttribute($kind->lastSuccessfulPullColumn());

        return $value === null ? null : CarbonImmutable::instance($value);
    }

    /**
     * @return HasMany<Pull, $this>
     */
    public function pulls(): HasMany
    {
        return $this->hasMany(Pull::class);
    }

    /**
     * @return HasMany<SaleLine, $this>
     */
    public function saleLines(): HasMany
    {
        return $this->hasMany(SaleLine::class);
    }

    /**
     * The Store's current stock, as its last successful stock Pull saw it.
     *
     * @return HasMany<StockBatch, $this>
     */
    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    /**
     * @return HasMany<CarriedProduct, $this>
     */
    public function carriedProducts(): HasMany
    {
        return $this->hasMany(CarriedProduct::class);
    }

    /**
     * @return HasMany<Stockout, $this>
     */
    public function stockouts(): HasMany
    {
        return $this->hasMany(Stockout::class);
    }

    /**
     * @return HasMany<LatePeriod, $this>
     */
    public function latePeriods(): HasMany
    {
        return $this->hasMany(LatePeriod::class);
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
