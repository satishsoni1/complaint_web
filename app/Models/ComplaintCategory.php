<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplaintCategory extends Model
{
    protected $fillable = [
        'division_id', 'name', 'name_mr', 'slug', 'description',
        'default_priority', 'sla_hours', 'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function getPriorityLabelAttribute(): string
    {
        return match($this->default_priority) {
            1 => 'low', 2 => 'medium', 3 => 'high', default => 'medium',
        };
    }
}
