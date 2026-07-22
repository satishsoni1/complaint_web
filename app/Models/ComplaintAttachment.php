<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintAttachment extends Model
{
    protected $fillable = [
        'complaint_id', 'file_path', 'file_name', 'file_type', 'file_size', 'uploaded_by',
        'stage', 'latitude', 'longitude', 'captured_at', 'ai_verdict', 'ai_confidence', 'ai_raw_response',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'captured_at' => 'datetime',
        'ai_confidence' => 'float',
        'ai_raw_response' => 'array',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFileUrlAttribute(): string
    {
        return asset('storage/'.$this->file_path);
    }
}
