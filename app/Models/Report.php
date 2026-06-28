<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'title', 'type', 'filters', 'format', 'file_path',
        'generated_by', 'status', 'error_message', 'file_size',
        'generated_at', 'expires_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'file_size' => 'integer',
        'generated_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if (!$this->file_path || $this->status !== 'completed') return null;
        return route('reports.download', $this->id);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
