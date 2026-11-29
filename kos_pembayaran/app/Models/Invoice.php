<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenancy_id',
        'period',
        'issue_date',
        'due_date',
        'status',
        'total',
        'is_handled',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'total' => 'integer',
        'is_handled' => 'boolean',
        'voided_at' => 'datetime',
    ];

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function reminderLogs(): HasMany
    {
        return $this->hasMany(ReminderLog::class);
    }

    public function paidAmount(): int
    {
        return (int) $this->paymentAllocations()
            ->whereHas('payment', function ($query) {
                $query->where('status', 'confirmed');
            })
            ->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, $this->total - $this->paidAmount());
    }

    public function recalculateTotal(): void
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += max(0, $item->amount - $item->waived_amount);
        }
        $this->total = $total;
        $this->save();
        $this->refreshStatus();
    }

    public function refreshStatus(): void
    {
        if ($this->voided_at !== null) {
            $this->status = 'void';
        } else {
            $paid = $this->paidAmount();
            if ($paid >= $this->total && $this->total > 0) {
                $this->status = 'paid';
            } elseif ($paid > 0) {
                $this->status = 'partial';
            } else {
                if (Carbon::today()->gt($this->due_date)) {
                    $this->status = 'overdue';
                } else {
                    $this->status = 'unpaid';
                }
            }
        }
        $this->save();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'Lunas',
            'overdue' => 'Terlambat',
            'partial' => 'Sebagian',
            'unpaid' => 'Belum bayar',
            'void' => 'Dibatalkan',
            default => $this->status,
        };
    }

    /**
     * Modul 2: Local Query Scopes
     */
    public function scopeBelumLunas(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereIn('status', ['unpaid', 'partial', 'overdue']);
    }

    public function scopeTerlambat(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'overdue');
    }

    public function scopeLunas(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'paid');
    }
}
