<?php

namespace App\Models;

use App\Enums\SalesDropOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A Store's one Sales Drop evaluation of a Business Day, with the figures it compared: the
 * first sales Pull from 10:00 WIB that can evaluate (the Store isn't Late and has 4 baseline
 * days) records it, and later Pulls that day don't evaluate again.
 *
 * @property int $id
 * @property int $store_id
 * @property string $business_day Y-m-d
 * @property Carbon $evaluated_at The Reference Time of the sales Pull that evaluated it.
 * @property int $net_sales Net Sales of the Business Day up to the Reference Time, in whole Rupiah.
 * @property int $baseline_average Average Net Sales up to the same time of day on the baseline days, rounded to whole Rupiah.
 * @property string|null $ratio Net Sales ÷ the baseline average (4 decimals); null when the baseline days sold nothing.
 * @property list<string> $baseline_days The 4 same weekdays compared with, most recent first (Y-m-d).
 * @property SalesDropOutcome $outcome
 * @property-read Store $store
 */
#[Fillable(['store_id', 'business_day', 'evaluated_at', 'net_sales', 'baseline_average', 'ratio', 'baseline_days', 'outcome'])]
class SalesDropEvaluation extends Model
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
            'evaluated_at' => 'datetime',
            'net_sales' => 'integer',
            'baseline_average' => 'integer',
            'baseline_days' => 'array',
            'outcome' => SalesDropOutcome::class,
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
