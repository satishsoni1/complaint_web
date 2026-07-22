<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    const PANEL_ROLES = [
        'super_admin', 'admin', 'chief_officer', 'department_head',
        'field_officer', 'ward_officer', 'mayor', 'employee',
    ];

    protected $fillable = [
        'name', 'name_mr', 'email', 'phone', 'avatar', 'role_id',
        'ward_no', 'address', 'is_active', 'is_verified',
        'otp', 'otp_expires_at', 'email_verified_at', 'password',
    ];

    protected $hidden = ['password', 'remember_token', 'otp', 'otp_expires_at'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'password' => 'hashed',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'generated_by');
    }

    public function headedDivision(): HasOne
    {
        return $this->hasOne(Division::class, 'head_id');
    }

    public function isAdmin(): bool
    {
        return in_array($this->role?->name, ['admin', 'super_admin']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->name === 'super_admin';
    }

    public function isEmployee(): bool
    {
        return $this->role?->name === 'employee';
    }

    public function isCitizen(): bool
    {
        return $this->role?->name === 'citizen' || $this->role === null;
    }

    public function isChiefOfficer(): bool
    {
        return $this->role?->name === 'chief_officer';
    }

    public function isDepartmentHead(): bool
    {
        return $this->role?->name === 'department_head';
    }

    public function isFieldOfficer(): bool
    {
        return $this->role?->name === 'field_officer';
    }

    public function isWardOfficer(): bool
    {
        return $this->role?->name === 'ward_officer';
    }

    public function isMayor(): bool
    {
        return $this->role?->name === 'mayor';
    }

    public function canAccessPanel(): bool
    {
        return $this->role && in_array($this->role->name, self::PANEL_ROLES);
    }

    public function hasRole(string $name): bool
    {
        return $this->role?->name === $name;
    }

    public function hasAnyRole(array $names): bool
    {
        return $this->role && in_array($this->role->name, $names);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        return str_starts_with($this->avatar, 'http') ? $this->avatar : asset('storage/'.$this->avatar);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->whereHas('role', fn ($q) => $q->where('name', $role));
    }
}
