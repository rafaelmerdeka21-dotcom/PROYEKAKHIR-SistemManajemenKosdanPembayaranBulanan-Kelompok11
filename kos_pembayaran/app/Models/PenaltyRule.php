<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenaltyRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'is_active',
        'amount_per_day',
        'grace_days',
        'max_days',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'amount_per_day' => 'integer',
        'grace_days' => 'integer',
        'max_days' => 'integer',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
