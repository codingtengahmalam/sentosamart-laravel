<?php

namespace App\Models;

use App\Enums\StoreStatus;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        ];
    }

    /**
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
