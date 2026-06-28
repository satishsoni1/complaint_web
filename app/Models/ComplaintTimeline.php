<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintTimeline extends Model
{
    protected $fillable = [
        'complaint_id', 'created_by', 'title', 'title_mr',
        'description', 'description_mr', 'status', 'media_paths', 'actor_type',
    ];

    protected $casts = ['media_paths' => 'array'];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
