<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'type',
        'description',
        'amount',
        'waived_amount',
        'waive_reason',
    ];

    protected $casts = [
        'amount' => 'integer',
        'waived_amount' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function effectiveAmount(): int
    {
        return max(0, $this->amount - $this->waived_amount);
    }
}
