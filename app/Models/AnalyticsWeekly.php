<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsWeekly extends Model
{
    protected $table = 'analytics_weekly';

    protected $fillable = [
        'year', 'week', 'week_start', 'week_end', 'division_id',
        'total_complaints', 'pending', 'in_progress', 'resolved', 'rejected',
        'avg_resolution_hours', 'resolution_rate', 'avg_rating',
        'top_categories', 'ward_breakdown',
    ];

    protected $casts = [
        'week_start' => 'date',
        'week_end' => 'date',
        'top_categories' => 'array',
        'ward_breakdown' => 'array',
        'avg_resolution_hours' => 'float',
        'resolution_rate' => 'float',
        'avg_rating' => 'float',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
