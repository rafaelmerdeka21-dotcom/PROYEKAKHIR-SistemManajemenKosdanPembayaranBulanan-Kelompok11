<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenancy_id',
        'amount',
        'received_at',
        'status',
        'settled_at',
        'settlement_note',
        'deducted_amount',
    ];

    protected $casts = [
        'amount' => 'integer',
        'received_at' => 'date',
        'settled_at' => 'datetime',
        'deducted_amount' => 'integer',
    ];

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }
}
