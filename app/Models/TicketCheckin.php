<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketCheckin extends Model
{
    protected $fillable = ['ticket_id', 'checkin_date', 'checked_in_at', 'checked_in_by'];

    protected $casts = ['checkin_date' => 'date', 'checked_in_at' => 'datetime'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
