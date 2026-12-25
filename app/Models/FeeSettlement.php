<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pembayaran fee platform (penjualan OTS dan upgrade) dari EO ke admin. */
class FeeSettlement extends Model
{
    protected $fillable = ['eo_id', 'created_by', 'amount', 'note'];

    protected $casts = ['amount' => 'decimal:2'];

    public function eo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eo_id');
    }
}
