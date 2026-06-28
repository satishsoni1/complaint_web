<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'division_id', 'employee_code', 'designation',
        'designation_mr', 'ward_no', 'is_active', 'joined_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'joined_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'assigned_to');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getPendingComplaintsCountAttribute(): int
    {
        return $this->assignedComplaints()->whereIn('status', ['assigned', 'in_progress'])->count();
    }

    public function getResolvedComplaintsCountAttribute(): int
    {
        return $this->assignedComplaints()->where('status', 'resolved')->count();
    }
}
