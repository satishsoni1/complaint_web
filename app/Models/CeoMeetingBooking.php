<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CeoMeetingBooking extends Model
{
    protected $fillable = [
        'slot_id', 'user_id', 'complaint_id', 'purpose', 'status', 'notes',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(CeoMeetingSlot::class, 'slot_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
