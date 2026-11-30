<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    /** @var array<string, array{label: string, description: string, monthly_rent: int, default_photo: string}> */
    public const TYPE_OPTIONS = [
        'economical' => [
            'label' => 'Ekonomis / Standar',
            'description' => 'Kamar mandi luar bersama, kasur, lemari 1 pintu, meja dan kursi lipat, kipas angin. Termasuk listrik, air, dan Wi-Fi.',
            'monthly_rent' => 500000,
            'default_photo' => 'images/rooms/economical.jpg',
        ],
        'regular' => [
            'label' => 'Reguler',
            'description' => 'Kamar mandi dalam (kloset jongkok atau duduk dan shower), kasur, lemari 2 pintu, meja dan kursi belajar, kipas angin atau ventilasi udara, dan Wi-Fi.',
            'monthly_rent' => 850000,
            'default_photo' => 'images/rooms/regular.jpg',
        ],
        'exclusive' => [
            'label' => 'Eksklusif / AC',
            'description' => 'Kamar mandi dalam (kloset duduk dan shower), kasur, AC, lemari 2 pintu, meja kerja dan kursi, dan Wi-Fi.',
            'monthly_rent' => 1400000,
            'default_photo' => 'images/rooms/exclusive.jpg',
        ],
    ];

    protected $fillable = [
        'property_id',
        'number',
        'room_type',
        'photo_path',
        'default_rent',
        'status',
        'is_active',
    ];

    protected $casts = [
        'default_rent' => 'integer',
        'is_active' => 'boolean',
    ];

    public static function priceForType(string $roomType): int
    {
        if (! isset(self::TYPE_OPTIONS[$roomType])) {
            throw new InvalidArgumentException("Unknown room type [{$roomType}].");
        }

        return self::TYPE_OPTIONS[$roomType]['monthly_rent'];
    }

    /**
     * @return array{label: string, description: string, monthly_rent: int, default_photo: string}|null
     */
    public function roomTypeDetails(): ?array
    {
        return self::TYPE_OPTIONS[$this->room_type] ?? null;
    }

    public function hasCustomPhoto(): bool
    {
        return is_string($this->photo_path) && $this->photo_path !== '';
    }

    public function photoUrl(): ?string
    {
        if ($this->hasCustomPhoto()) {
            return Storage::disk(config('filesystems.uploads.public'))->url($this->photo_path);
        }

        $defaultPhoto = $this->roomTypeDetails()['default_photo'] ?? null;

        return $defaultPhoto ? asset($defaultPhoto) : null;
    }

    public function roomTypeLabel(): string
    {
        return $this->roomTypeDetails()['label'] ?? 'Tipe belum dipilih';
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function activeTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class)->where('status', 'active');
    }

    /**
     * Modul 2: Local Query Scopes
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeKosong(Builder $query): Builder
    {
        return $query->where('status', 'empty');
    }

    public function scopeTerisi(Builder $query): Builder
    {
        return $query->where('status', 'occupied');
    }
}
