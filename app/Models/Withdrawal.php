<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Withdrawal extends Model
{
    public const PENDING = 'pending';

    public const LEGACY_PENDING = 'legacy_pending';

    public const APPROVED = 'approved';

    public const COMPLETED = 'completed';

    public const REJECTED = 'rejected';

    public const BALANCE_STATUSES = [self::PENDING, self::LEGACY_PENDING, self::APPROVED, self::COMPLETED];

    public const LABELS = [
        self::PENDING => 'Menunggu persetujuan admin',
        self::LEGACY_PENDING => 'Perlu verifikasi withdraw lama',
        self::APPROVED => 'Disetujui, menunggu transfer',
        self::COMPLETED => 'Selesai',
        self::REJECTED => 'Ditolak',
    ];

    protected $fillable = [
        'eo_id', 'user_id', 'reviewed_by', 'reviewed_at', 'paid_at', 'admin_note',
        'beneficiary_name', 'beneficiary_account', 'beneficiary_bank',
        'amount', 'status',
    ];

    protected $casts = [
        'beneficiary_name' => 'encrypted',
        'beneficiary_account' => 'encrypted',
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function eo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eo_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'withdrawal_payments');
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
}
