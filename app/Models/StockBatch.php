<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Batch in a Store's current stock: one product sharing a single expiry date, as the last
 * successful stock Pull saw it. Every stock Pull replaces the Store's Batches; only Batches
 * with stock are kept.
 *
 * @property int $id
 * @property int $store_id
 * @property int $product_id
 * @property string $batch_no
 * @property int $quantity
 * @property string $expiry_date Y-m-d
 * @property-read Store $store
 * @property-read Product $product
 */
#[Fillable(['store_id', 'product_id', 'batch_no', 'quantity', 'expiry_date'])]
class StockBatch extends Model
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
            'quantity' => 'integer',
            'expiry_date' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
