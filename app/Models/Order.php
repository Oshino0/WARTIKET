<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const SENT = 'sent';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    public const REFUNDED = 'refunded';

    /** Set on the original order once every ticket in it has been upgraded. */
    public const UPGRADED = 'upgraded';

    /** Orders whose money counts as revenue. An upgraded order was paid in full before the upgrade. */
    public const REVENUE_STATUSES = [self::PAID, self::SENT, self::UPGRADED];

    public const LABELS = [
        self::PENDING => 'Menunggu pembayaran',
        self::PAID => 'Dibayar',
        self::SENT => 'Tiket terkirim',
        self::EXPIRED => 'Kedaluwarsa',
        self::CANCELLED => 'Dibatalkan',
        self::REFUNDED => 'Dana dikembalikan',
        self::UPGRADED => 'Di-upgrade',
    ];

    protected $fillable = [
        'order_number', 'user_id', 'eo_id', 'source', 'sold_by', 'platform_fee_rate', 'buyer_name', 'buyer_email', 'buyer_phone',
        'subtotal', 'admin_fee', 'total', 'status', 'expires_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'platform_fee_rate' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function scopeOwnedBy($query, ?int $eoId)
    {
        return $eoId ? $query->where('orders.eo_id', $eoId) : $query->whereRaw('1 = 0');
    }

    /** Cari di Order ID (termasuk Order ID Midtrans, mis. JT-...-1) dan data pelanggan. */
    public function scopeSearch($query, mixed $term)
    {
        $term = is_string($term) ? trim($term) : '';

        return $query->when($term !== '', fn ($q) => $q->where(function ($m) use ($term): void {
            $like = "%$term%";
            // "0812...", "62812..." dan "+62812..." harus menemukan orang yang sama.
            if ($phone = \App\Support\Phone::searchTerm($term)) {
                $m->orWhere('buyer_phone', 'like', "%$phone%")
                    ->orWhereHas('user', fn ($u) => $u->where('phone', 'like', "%$phone%"));
            }
            $m->where('order_number', 'like', $like)
                ->orWhere('buyer_name', 'like', $like)
                ->orWhere('buyer_email', 'like', $like)
                ->orWhere('buyer_phone', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orWhereHas('items.tickets', fn ($t) => $t->where('ticket_code', 'like', $like))
                ->orWhereHas('payments', fn ($p) => $p->where('reference_id', 'like', $like)->orWhere('midtrans_order_id', 'like', $like));
        }));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eo_id');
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

    public function platformFee(): float
    {
        return round((float) $this->subtotal * (float) $this->platform_fee_rate / 100, 2);
    }

    public function midtransFee(): float
    {
        return round($this->payments->sum(fn (Payment $p) => $p->gatewayFee()), 2);
    }

    /**
     * Rincian uang satu pesanan. Untuk admin, gross = total bayar pembeli (termasuk biaya layanan);
     * untuk EO, gross = harga tiket. Bersih keduanya sama: bagian penjual.
     */
    public function money(bool $admin = false): array
    {
        $counted = in_array($this->status, self::REVENUE_STATUSES, true);
        $gross = (float) ($admin ? $this->total : $this->subtotal);
        $platform = $counted ? $this->platformFee() + ($admin ? (float) $this->admin_fee : 0) : 0.0;
        $midtrans = $counted ? $this->midtransFee() : 0.0;

        $net = $counted ? round($gross - $platform - $midtrans, 2) : 0.0;

        return ['counted' => $counted, 'gross' => $gross, 'platform' => $platform, 'midtrans' => $midtrans,
            'net' => $net, 'admin_net' => $counted ? $this->adminNet($gross, $platform, $midtrans) : 0.0,
            'admin_midtrans' => $this->adminMidtrans($midtrans)];
    }

    /**
     * Bersih admin. Event EO: fee platform penuh, karena fee Midtrans sudah dipotong dari bagian EO.
     * Event milik platform: tiketnya juga milik admin, jadi gross − fee Midtrans.
     */
    public function adminNet(float $gross, float $platform, float $midtrans): float
    {
        return round(($this->eo_id ? $platform : $gross) - $this->adminMidtrans($midtrans), 2);
    }

    /** Fee Midtrans yang menjadi beban admin: hanya untuk event milik platform. */
    public function adminMidtrans(float $midtrans): float
    {
        return $this->eo_id ? 0.0 : $midtrans;
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public static function filterLabels(): array
    {
        return array_diff_key(self::LABELS, array_flip([
            self::REFUNDED,
        ]));
    }
}
