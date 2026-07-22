<?php

namespace App\Models;

use App\Events\ComplaintStatusChanged;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'complaint_no', 'user_id', 'division_id', 'category_id', 'assigned_to',
        'description', 'description_en', 'location', 'ward_no', 'latitude', 'longitude',
        'status', 'priority', 'media_paths', 'admin_notes', 'rejection_reason',
        'is_anonymous', 'rating', 'feedback', 'progress_percent',
        'assigned_at', 'resolved_at', 'closed_at', 'due_at',
    ];

    protected $casts = [
        'media_paths' => 'array',
        'is_anonymous' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'rating' => 'integer',
        'progress_percent' => 'integer',
        'assigned_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'due_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($complaint) {
            if (empty($complaint->complaint_no)) {
                $complaint->complaint_no = self::generateComplaintNo();
            }
        });

        static::updated(function ($complaint) {
            if ($complaint->isDirty('status')) {
                event(new ComplaintStatusChanged($complaint));
            }
        });
    }

    public static function generateComplaintNo(): string
    {
        $year = date('Y');
        $count = self::whereYear('created_at', $year)->count() + 1;

        return 'CMP'.$year.str_pad($count, 5, '0', STR_PAD_LEFT);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class);
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(ComplaintTimeline::class)->orderBy('created_at', 'asc');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    public function scopeInProgress($query)
    {
        return $query->whereIn('status', ['assigned', 'in_progress']);
    }

    public function scopeByDivision($query, int $divisionId)
    {
        return $query->where('division_id', $divisionId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByWard($query, string $ward)
    {
        return $query->where('ward_no', $ward);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('complaint_no', 'like', "%$search%")
                ->orWhere('description', 'like', "%$search%")
                ->orWhere('location', 'like', "%$search%");
        });
    }

    public function getResolutionTimeHoursAttribute(): ?float
    {
        if (! $this->resolved_at) {
            return null;
        }

        return round($this->created_at->diffInMinutes($this->resolved_at) / 60, 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_at && now()->isAfter($this->due_at) && ! in_array($this->status, ['resolved', 'closed']);
    }

    public function getMediaUrlsAttribute(): array
    {
        if (! $this->media_paths) {
            return [];
        }

        return array_map(fn ($path) => asset('storage/'.$path), $this->media_paths);
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending' => '#FF9800',
            'assigned' => '#2196F3',
            'in_progress' => '#9C27B0',
            'resolved' => '#4CAF50',
            'closed' => '#607D8B',
            'rejected' => '#F44336',
            default => '#9E9E9E',
        };
    }
}
