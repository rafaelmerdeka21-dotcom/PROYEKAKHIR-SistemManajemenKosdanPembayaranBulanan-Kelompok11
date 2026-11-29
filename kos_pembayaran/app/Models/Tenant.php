<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'whatsapp_number',
    ];

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public static function normalizeWhatsapp(string $phone): string
    {
        // Strip non-digits except leading +
        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($cleaned, '0')) {
            return '62' . substr($cleaned, 1);
        }

        if (str_starts_with($cleaned, '8')) {
            return '62' . $cleaned;
        }

        return $cleaned;
    }

    public function setWhatsappNumberAttribute($value): void
    {
        $this->attributes['whatsapp_number'] = self::normalizeWhatsapp((string) $value);
    }

    public function getFormattedPhoneAttribute(): string
    {
        $phone = $this->whatsapp_number;
        if (str_starts_with($phone, '62')) {
            return '+62 ' . substr($phone, 2, 3) . ' ' . substr($phone, 5, 4) . ' ' . substr($phone, 9);
        }
        return $phone;
    }
}
