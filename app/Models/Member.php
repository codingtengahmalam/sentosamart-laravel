<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A person holding a Sentosa Mart member card, kept by card number as their Home Store's
 * Store System sent it. Written only by the Member Pull. Their last purchase is not stored:
 * Last Activity is derived from Member Sales at any Store when it is read.
 *
 * @property int $id
 * @property string $card_no
 * @property string $name
 * @property string $phone
 * @property string $join_date Y-m-d
 * @property int $home_store_id
 * @property Carbon $pulled_at Reference Time of the Member Pull that last wrote this Member.
 * @property-read Store $homeStore
 */
#[Fillable(['card_no', 'name', 'phone', 'join_date', 'home_store_id', 'pulled_at'])]
class Member extends Model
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
            'join_date' => 'date:Y-m-d',
            'pulled_at' => 'datetime',
        ];
    }

    /**
     * The Store where the Member registered.
     *
     * @return BelongsTo<Store, $this>
     */
    public function homeStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'home_store_id');
    }
}
