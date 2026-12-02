<?php

use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $dummyRoomNumbers = ['A1', 'A2', 'A3', 'A4', 'A5', 'B1', 'B2', 'B3'];
        $dummyTenantNames = [
            'Budi Santoso',
            'Sari Indah',
            'Rina Marlina',
            'Eko Prasetyo',
            'Doni Setiawan',
            'Maya Anggraini',
        ];

        $kosMelati = Property::where('name', 'Kos Melati')->first();
        if ($kosMelati) {
            Room::where('property_id', $kosMelati->id)
                ->whereIn('number', $dummyRoomNumbers)
                ->delete();
        }

        Tenant::whereIn('name', $dummyTenantNames)
            ->whereDoesntHave('tenancies')
            ->delete();
    }

    public function down(): void
    {
        // Dummy data removal is intentionally irreversible.
    }
};
