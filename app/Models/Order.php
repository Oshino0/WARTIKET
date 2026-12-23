<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PENDING = 'pending';

    public const PENDING_VERIFICATION = 'pending_verification';

    public const PAID = 'paid';

    public const SENT = 'sent';

    public const REJECTED = 'rejected';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    public const REFUNDED = 'refunded';

    /** Set on the original order once every ticket in it has been upgraded. */
    public const UPGRADED = 'upgraded';

    /** Orders whose money counts as revenue. An upgraded order was paid in full before the upgrade. */
    public const REVENUE_STATUSES = [self::PAID, self::SENT, self::UPGRADED];

    public const LABELS = [
        self::PENDING => 'Menunggu pembayaran',
        self::PENDING_VERIFICATION => 'Menunggu verifikasi',
        self::PAID => 'Dibayar',
        self::SENT => 'Tiket terkirim',
        self::REJECTED => 'Ditolak',
        self::EXPIRED => 'Kedaluwarsa',
        self::CANCELLED => 'Dibatalkan',
        self::REFUNDED => 'Dana dikembalikan',
        self::UPGRADED => 'Di-upgrade',
    ];

    protected $fillable = [
        'order_number', 'user_id', 'eo_id', 'source', 'sold_by', 'commission_rate', 'buyer_name', 'buyer_email', 'buyer_phone',
        'subtotal', 'admin_fee', 'total', 'status', 'expires_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function scopeOwnedBy($query, ?int $eoId)
    {
        return $eoId ? $query->where('orders.eo_id', $eoId) : $query->whereRaw('1 = 0');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public static function filterLabels(): array
    {
        return array_diff_key(self::LABELS, array_flip([
            self::PENDING_VERIFICATION,
            self::REJECTED,
            self::REFUNDED,
        ]));
    }
}
