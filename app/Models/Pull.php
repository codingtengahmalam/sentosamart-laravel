<?php

namespace App\Models;

use App\Enums\PullKind;
use App\Enums\PullOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One read of a Store's sales, stock or Member data from its Store System for a Reference
 * Time, with its outcome (success or failed) and the error of a failed one.
 *
 * @property int $id
 * @property int $store_id
 * @property PullKind $kind
 * @property Carbon $reference_time
 * @property PullOutcome $outcome
 * @property string|null $error
 * @property int $record_count Records received from the Store System.
 * @property string|null $batch_id The job batch that ran this Pull, if it ran on the queue.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Store $store
 */
#[Fillable(['store_id', 'kind', 'reference_time', 'outcome', 'error', 'record_count', 'batch_id'])]
class Pull extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PullKind::class,
            'reference_time' => 'datetime',
            'outcome' => PullOutcome::class,
            'record_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
