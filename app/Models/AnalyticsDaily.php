<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsDaily extends Model
{
    protected $table = 'analytics_daily';

    protected $fillable = [
        'date', 'division_id', 'ward_no', 'total_complaints', 'pending',
        'assigned', 'in_progress', 'resolved', 'closed', 'rejected',
        'new_users', 'avg_resolution_hours', 'resolution_rate', 'avg_rating',
        'category_breakdown',
    ];

    protected $casts = [
        'date' => 'date',
        'category_breakdown' => 'array',
        'avg_resolution_hours' => 'float',
        'resolution_rate' => 'float',
        'avg_rating' => 'float',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function scopeForDivision($query, ?int $divisionId)
    {
        return $divisionId ? $query->where('division_id', $divisionId) : $query->whereNull('division_id');
    }

    public function scopeForDateRange($query, $from, $to)
    {
        return $query->whereBetween('date', [$from, $to]);
    }
}
