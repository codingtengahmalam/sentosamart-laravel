<?php

namespace App\Models;

use App\Enums\SaleLineType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A sale line as the Store System reports it, identified by Store + transaction number + line
 * number so re-pulling a window never counts it twice. Net Sales is the sum of net amounts
 * (returns and voids are negative). Written only by the sales Pull, in bulk.
 *
 * @property int $id
 * @property int $store_id
 * @property string $transaction_no
 * @property int $line_no
 * @property Carbon $sold_at
 * @property string $business_day The WIB Business Day of sold_at (Y-m-d).
 * @property SaleLineType $type
 * @property int $product_id
 * @property int $quantity
 * @property int $net_amount Whole Rupiah, including PPN, after discounts.
 * @property string|null $member_card_no
 * @property-read Store $store
 * @property-read Product $product
 */
class SaleLine extends Model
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
            'sold_at' => 'datetime',
            'type' => SaleLineType::class,
            'line_no' => 'integer',
            'quantity' => 'integer',
            'net_amount' => 'integer',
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
