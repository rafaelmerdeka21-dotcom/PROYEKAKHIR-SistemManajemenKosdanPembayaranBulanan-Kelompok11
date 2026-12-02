<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CleaningReport extends Model
{
    protected $fillable = [
        'property_id',
        'staff_user_id',
        'cleaned_at',
        'area',
        'notes',
        'file_path',
        'file_data',
        'mime_type',
    ];

    protected $hidden = [
        'file_data',
    ];

    protected function casts(): array
    {
        return [
            'cleaned_at' => 'date',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }
}
