<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CeoMeetingSlot extends Model
{
    protected $fillable = [
        'created_by', 'date', 'start_time', 'end_time', 'status',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(CeoMeetingBooking::class, 'slot_id');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }
}
