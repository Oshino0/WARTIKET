<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A settlement transfer from the platform to an Event Organizer. */
class EoPayout extends Model
{
    protected $fillable = ['eo_id', 'amount', 'paid_at', 'note', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'date'];

    public function eo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eo_id');
    }
}
