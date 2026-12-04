<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'whatsapp_number', 'password', 'role', 'status', 'auth_version', 'last_login_at', 'profile_photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = [
        'role' => 'owner',
        'status' => 'active',
        'auth_version' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class, 'resident_user_id');
    }

    public function activeTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class, 'resident_user_id')
            ->where('status', 'active')
            ->whereNull('end_date');
    }

    public function emailVerificationCode(): HasOne
    {
        return $this->hasOne(ResidentEmailVerification::class);
    }

    public function assignedProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'staff_property_assignments')
            ->withPivot(['assigned_by_user_id', 'assigned_at', 'revoked_at'])
            ->withTimestamps()
            ->wherePivotNull('revoked_at');
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role ?? 'owner', $roles, true);
        }

        return ($this->role ?? 'owner') === $roles;
    }

    public function isOwner(): bool
    {
        return $this->hasRole('owner');
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staff');
    }

    public function isResident(): bool
    {
        return $this->hasRole('resident');
    }

    public function isAdmin(): bool
    {
        return $this->isOwner();
    }

    public function canAccessProperty(Property $property): bool
    {
        if ($this->isOwner()) {
            return (int) $property->user_id === (int) $this->id;
        }

        return $this->isStaff()
            && $this->status === 'active'
            && $this->assignedProperties()->whereKey($property->getKey())->exists();
    }
}
