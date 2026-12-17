<?php

namespace App\Models;

use App\Enums\AlertKind;
use App\Mail\LateStoreAlert;
use App\Mail\SalesDropAlert;
use App\Mail\StockoutAlert;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Carbon;

/**
 * An Alert about a Stockout, a Sales Drop or a Late Store, recorded once per occurrence (the
 * unique `occurrence`, e.g. "stockout:42"), so it is never sent twice. It is recorded even
 * when nobody receives it by email; each recipient's delivery is an AlertRecipient.
 *
 * @property int $id
 * @property AlertKind $kind
 * @property string $occurrence What it is about, unique per kind and occurrence: "stockout:{stockout id}", "late:{late period id}", "sales-drop:{store id}:{Business Day}".
 * @property int $store_id
 * @property int|null $product_id The product of a Stockout Alert.
 * @property int|null $stockout_id The Stockout of a Stockout Alert.
 * @property int|null $late_period_id The Late Period of a Late Store Alert.
 * @property Carbon $occurred_at The Reference Time that raised it.
 * @property array<string, mixed> $details The figures the email shows, as they were when it was raised.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Store $store
 * @property-read Product|null $product
 * @property-read Stockout|null $stockout
 * @property-read LatePeriod|null $latePeriod
 * @property-read Collection<int, AlertRecipient> $recipients
 */
#[Fillable(['kind', 'occurrence', 'store_id', 'product_id', 'stockout_id', 'late_period_id', 'occurred_at', 'details'])]
class Alert extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AlertKind::class,
            'occurred_at' => 'datetime',
            'details' => 'array',
        ];
    }

    /**
     * The email of this Alert for one recipient.
     */
    public function mailFor(User $recipient): Mailable
    {
        return match ($this->kind) {
            AlertKind::Stockout => new StockoutAlert($this, $recipient),
            AlertKind::LateStore => new LateStoreAlert($this, $recipient),
            AlertKind::SalesDrop => new SalesDropAlert($this, $recipient),
        };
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
     * @return BelongsTo<Stockout, $this>
     */
    public function stockout(): BelongsTo
    {
        return $this->belongsTo(Stockout::class);
    }

    /**
     * @return BelongsTo<LatePeriod, $this>
     */
    public function latePeriod(): BelongsTo
    {
        return $this->belongsTo(LatePeriod::class);
    }

    /**
     * @return HasMany<AlertRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(AlertRecipient::class);
    }
}
