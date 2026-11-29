<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'address',
        'timezone',
        'bank_name',
        'bank_account_no',
        'bank_account_name',
        'utilities_mode',
        'bill_creation_days',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'bill_creation_days' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function staffUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'staff_property_assignments')
            ->withPivot(['assigned_by_user_id', 'assigned_at', 'revoked_at'])
            ->withTimestamps()
            ->wherePivotNull('revoked_at');
    }

    public function penaltyRule(): HasOne
    {
        return $this->hasOne(PenaltyRule::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function messageTemplates(): HasMany
    {
        return $this->hasMany(MessageTemplate::class);
    }
}
