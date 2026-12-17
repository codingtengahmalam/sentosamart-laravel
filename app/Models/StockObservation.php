<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The total quantity of one product across its Batches that one stock Pull saw at a Store:
 * every product the Store System reported, plus every Carried Product it left out (at zero).
 * It decides Carried Products, carried-during-period and when Stockouts start and end.
 *
 * @property int $id
 * @property int $pull_id
 * @property int $store_id
 * @property int $product_id
 * @property Carbon $observed_at The Pull's Reference Time.
 * @property int $quantity
 */
#[Fillable(['pull_id', 'store_id', 'product_id', 'observed_at', 'quantity'])]
class StockObservation extends Model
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
            'observed_at' => 'datetime',
            'quantity' => 'integer',
        ];
    }
}
