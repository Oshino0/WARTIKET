<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Payment extends Model
{
    public const PENDING = 'pending';

    public const PROCESSING = 'processing';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    public const REFUNDED = 'refunded';

    public const LABELS = [
        self::PENDING => 'Menunggu',
        self::PROCESSING => 'Diproses',
        self::PAID => 'Dibayar',
        self::FAILED => 'Gagal',
        self::EXPIRED => 'Kedaluwarsa',
        self::REFUNDED => 'Dikembalikan',
    ];

    protected $fillable = [
        'order_id', 'collected_by', 'reference_id', 'midtrans_order_id', 'transaction_id', 'snap_token',
        'payment_url', 'provider',
        'amount', 'payment_method', 'status', 'paid_at', 'expires_at',
        'callback_payload', 'needs_review', 'review_note', 'midtrans_fee',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'callback_payload' => 'array',
        'needs_review' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function withdrawals(): BelongsToMany
    {
        return $this->belongsToMany(Withdrawal::class, 'withdrawal_payments');
    }

    /** Fee Midtrans: angka asli bila sudah tersimpan, selain itu estimasi per metode. */
    public function gatewayFee(): float
    {
        if ($this->provider !== 'midtrans' || $this->status !== self::PAID) {
            return 0.0;
        }
        if ($this->midtrans_fee !== null) {
            return (float) $this->midtrans_fee;
        }

        $rate = config('midtrans.fees.'.explode('/', (string) $this->payment_method)[0]);
        if (! $rate) {
            return 0.0;
        }

        $fee = $rate['flat'] + (float) $this->amount * $rate['percent'] / 100;

        return round($fee * ($rate['vat'] ? 1.11 : 1), 2);
    }

    /** Nama channel seperti di dashboard Midtrans, mis. "bank_transfer/bca" → "Bank Transfer". */
    public function channel(): string
    {
        if (! $this->payment_method) {
            return '–';
        }

        $type = explode('/', $this->payment_method)[0];

        return ['qris' => 'QRIS', 'gopay' => 'GoPay', 'shopeepay' => 'ShopeePay', 'echannel' => 'Mandiri Bill'][$type]
            ?? ucwords(str_replace('_', ' ', $type));
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }


}
