<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenancy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'room_id',
        'tenant_id',
        'resident_user_id',
        'start_date',
        'end_date',
        'rent_amount',
        'due_day',
        'deposit_amount',
        'credit_balance',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'rent_amount' => 'integer',
        'due_day' => 'integer',
        'deposit_amount' => 'integer',
        'credit_balance' => 'integer',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function residentAccount(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_user_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function residentReports(): HasMany
    {
        return $this->hasMany(ResidentReport::class);
    }

    public function activeDeposit(): HasOne
    {
        return $this->hasOne(Deposit::class)->latestOfMany();
    }
}
