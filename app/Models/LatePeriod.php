<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One period during which a Store is a Late Store: from the late-store check that finds its
 * oldest last successful Pull more than 2 hours old until the successful Pull that brings
 * every kind back within 2 hours. A Store has at most one open Late Period.
 *
 * @property int $id
 * @property int $store_id
 * @property Carbon $started_at The Reference Time of the check that opened it.
 * @property Carbon|null $last_success_at The oldest last successful Pull across kinds when it opened; null when a kind was never pulled.
 * @property Carbon|null $ended_at The Reference Time of the Pull that closed it.
 * @property-read Store $store
 * @property-read Alert|null $alert
 */
#[Fillable(['store_id', 'started_at', 'last_success_at', 'ended_at'])]
class LatePeriod extends Model
{
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_success_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Late Periods that have not ended: the Store is Late now.
     *
     * @param  Builder<LatePeriod>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * The Late Store Alert, when one was raised.
     *
     * @return HasOne<Alert, $this>
     */
    public function alert(): HasOne
    {
        return $this->hasOne(Alert::class);
    }
}
