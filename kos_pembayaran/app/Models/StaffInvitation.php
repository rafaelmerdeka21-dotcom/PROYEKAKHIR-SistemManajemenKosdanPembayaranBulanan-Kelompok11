<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StaffInvitation extends Model
{
    protected $fillable = [
        'name',
        'email',
        'token_hash',
        'invited_by_user_id',
        'status',
        'expires_at',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'staff_invitation_properties')
            ->withTimestamps();
    }
}
