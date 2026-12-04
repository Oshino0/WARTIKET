<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TicketType extends Model
{
    use SoftDeletes;

    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const SINGLE = 'single';
    public const DAILY = 'daily';
    public const FULL = 'full';

    protected $fillable = [
        'product_id', 'name', 'price', 'quota', 'sold', 'reserved',
        'min_per_order', 'max_per_order', 'sale_start', 'sale_end', 'status',
        'pass_type', 'valid_date', 'is_sold_out',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_start' => 'datetime',
        'sale_end' => 'datetime',
        'valid_date' => 'date',
        'is_sold_out' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Manual EO switch: buyers see Sold Out even if quota remains (pending payments still complete). */
    public function isSoldOut(): bool
    {
        return $this->is_sold_out || $this->available() === 0;
    }

    /** Whether a ticket of this type may be used on the given calendar day. */
    public function isValidOn(\Illuminate\Support\Carbon $date): bool
    {
        if ($this->pass_type === self::DAILY) {
            return $this->valid_date?->isSameDay($date) ?? false;
        }

        $product = $this->product;

        return (! $product?->start_at || $date->gte($product->start_at->copy()->startOfDay()))
            && (! $product?->end_at || $date->lte($product->end_at->copy()->endOfDay()));
    }

    public function available(): int
    {
        return max(0, $this->quota - $this->sold - $this->reserved);
    }

    public function inSalePeriod(): bool
    {
        return (! $this->sale_start || $this->sale_start->lte(now()))
            && (! $this->sale_end || $this->sale_end->gte(now()));
    }

    /** Sellable right now, ignoring stock. */
    public function isOnSale(): bool
    {
        return $this->status === self::ACTIVE
            && $this->inSalePeriod()
            && $this->product?->isOnSale();
    }
}
