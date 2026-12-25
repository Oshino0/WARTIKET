<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = ['order_item_id', 'upgraded_from_id', 'ticket_code', 'qr_token', 'status', 'checked_in_at', 'checked_in_by', 'quantity'];

    protected $attributes = ['quantity' => 1];

    protected $casts = ['checked_in_at' => 'datetime'];

    protected $hidden = ['qr_token'];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function upgradedFrom(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'upgraded_from_id');
    }

    public function upgradedTo(): HasMany
    {
        return $this->hasMany(self::class, 'upgraded_from_id');
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(TicketCheckin::class);
    }

    /**
     * Record entry for one day. Returns false when the ticket was already used that day.
     * Safe under concurrent scans: the unique (ticket_id, checkin_date) key decides the winner.
     */
    public function checkIn(\Illuminate\Support\Carbon $date, ?int $userId, ?\Illuminate\Support\Carbon $at = null): bool
    {
        $at ??= now();

        try {
            $this->checkins()->create([
                'checkin_date' => $date->toDateString(),
                'checked_in_at' => $at,
                'checked_in_by' => $userId,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return false;
        }

        $this->forceFill(['checked_in_at' => $at, 'checked_in_by' => $userId])->save();

        return true;
    }

    public function scans(): HasMany
    {
        return $this->hasMany(TicketScan::class);
    }
}
