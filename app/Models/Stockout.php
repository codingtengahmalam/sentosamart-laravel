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
 * One period during which a Carried Product is Out of Stock at a Store: from the first stock
 * Pull that sees its total at zero until the first that sees it above zero. Counted in the
 * (WIB) month it starts. A Store has at most one open Stockout per product.
 *
 * @property int $id
 * @property int $store_id
 * @property int $product_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property-read Store $store
 * @property-read Product $product
 * @property-read Alert|null $alert
 */
#[Fillable(['store_id', 'product_id', 'started_at', 'ended_at'])]
class Stockout extends Model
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
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Stockouts that have not ended: the product is Out of Stock now.
     *
     * @param  Builder<Stockout>  $query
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
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The Stockout Alert, when one was raised (a Not Connected Store raises none).
     *
     * @return HasOne<Alert, $this>
     */
    public function alert(): HasOne
    {
        return $this->hasOne(Alert::class);
    }
}
