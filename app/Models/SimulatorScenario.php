<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The demo scenarios set on one Store's simulated Store System, kept until cleared: it stops
 * responding, some products are forced Out of Stock, or one Business Day's sales drop.
 *
 * @property int $id
 * @property string $store_code
 * @property bool $not_responding
 * @property list<string> $out_of_stock_product_codes
 * @property string|null $sales_drop_business_day Y-m-d
 * @property string|null $sales_drop_multiplier Share (0–1) of the usual transactions that still happen.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['store_code', 'not_responding', 'out_of_stock_product_codes', 'sales_drop_business_day', 'sales_drop_multiplier'])]
class SimulatorScenario extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'not_responding' => false,
        'out_of_stock_product_codes' => '[]',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'not_responding' => 'boolean',
            'out_of_stock_product_codes' => 'array',
        ];
    }
}
