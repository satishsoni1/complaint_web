<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsMonthly extends Model
{
    protected $table = 'analytics_monthly';

    protected $fillable = [
        'year', 'month', 'division_id', 'total_complaints', 'pending',
        'in_progress', 'resolved', 'rejected', 'new_users',
        'avg_resolution_hours', 'resolution_rate', 'avg_rating',
        'daily_breakdown', 'category_breakdown', 'ward_breakdown',
    ];

    protected $casts = [
        'daily_breakdown' => 'array',
        'category_breakdown' => 'array',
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
