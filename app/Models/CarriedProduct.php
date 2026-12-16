<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A product that has had stock above zero at a Store at least once, from the first stock Pull
 * that saw it there. Only a Carried Product can be Out of Stock.
 *
 * @property int $id
 * @property int $store_id
 * @property int $product_id
 * @property Carbon $first_carried_at
 * @property-read Product $product
 */
#[Fillable(['store_id', 'product_id', 'first_carried_at'])]
class CarriedProduct extends Model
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
            'first_carried_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
