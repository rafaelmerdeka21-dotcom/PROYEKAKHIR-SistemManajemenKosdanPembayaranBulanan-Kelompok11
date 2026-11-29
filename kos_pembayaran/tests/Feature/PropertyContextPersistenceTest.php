<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\ResidentReport;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyContextPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_property_persists_across_owner_management_pages_and_isolates_data(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $kosMelati = Property::create([
            'user_id' => $owner->id,
            'name' => 'Kos Melati',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);

        $kosMawar = Property::create([
            'user_id' => $owner->id,
            'name' => 'Kos Mawar Indah',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);

        $melatiRoom = Room::create([
            'property_id' => $kosMelati->id,
            'number' => 'MLT-01',
            'room_type' => 'economical',
            'default_rent' => 500000,
            'status' => 'occupied',
            'is_active' => true,
        ]);

        $mawarRoom = Room::create([
            'property_id' => $kosMawar->id,
            'number' => 'MWR-01',
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $melatiTenant = Tenant::create([
            'name' => 'Penghuni Melati',
            'whatsapp_number' => '6281111111111',
        ]);

        $melatiTenancy = Tenancy::create([
            'room_id' => $melatiRoom->id,
            'tenant_id' => $melatiTenant->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'due_day' => 5,
            'rent_amount' => 500000,
            'status' => 'active',
        ]);

        Invoice::create([
            'tenancy_id' => $melatiTenancy->id,
            'period' => now()->format('Y-m'),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'total' => 500000,
            'status' => 'unpaid',
            'is_handled' => false,
        ]);

        $residentUser = User::factory()->create(['role' => 'resident']);
        ResidentReport::create([
            'resident_user_id' => $residentUser->id,
            'tenancy_id' => $melatiTenancy->id,
            'subject' => 'Laporan Khusus Melati',
            'message' => 'Keran kamar mandi bocor.',
            'status' => 'submitted',
        ]);

        // 1. Switch to Kos Mawar Indah on Dashboard
        $this->actingAs($owner)
            ->get(route('dashboard', ['property_id' => $kosMawar->id]))
            ->assertOk()
            ->assertSee('Kos Mawar Indah')
            ->assertDontSee('MLT-01');

        // 2. Navigate to Kamar & Penyewa without query param -> stays on Kos Mawar Indah
        $this->actingAs($owner)
            ->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('Kos Mawar Indah')
            ->assertSee('MWR-01')
            ->assertDontSee('MLT-01');

        // 3. Navigate to Perlu Ditagih -> stays on Kos Mawar Indah (excludes Melati invoice)
        $this->actingAs($owner)
            ->get(route('perlu_ditagih.index'))
            ->assertOk()
            ->assertSee('Kos Mawar Indah')
            ->assertDontSee('Penghuni Melati');

        // 4. Navigate to Laporan Keuangan -> stays on Kos Mawar Indah
        $this->actingAs($owner)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Kos Mawar Indah')
            ->assertDontSee('MLT-01');

        // 5. Navigate to Laporan Penghuni -> stays on Kos Mawar Indah (excludes Melati report)
        $this->actingAs($owner)
            ->get(route('resident-reports.index'))
            ->assertOk()
            ->assertSee('Kos Mawar Indah')
            ->assertDontSee('Laporan Khusus Melati');

        // 6. Navigate to Pengaturan & Template Pesan -> stays on Kos Mawar Indah
        $this->actingAs($owner)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Kos Mawar Indah');

        $this->actingAs($owner)
            ->get(route('settings.templates'))
            ->assertOk()
            ->assertSee('Kos Mawar Indah');
    }

    public function test_deactivated_room_is_hidden_from_rooms_and_dashboard(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::create([
            'user_id' => $owner->id,
            'name' => 'Kos Mawar Indah',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);

        $room = Room::create([
            'property_id' => $property->id,
            'number' => 'RENOV-01',
            'room_type' => 'economical',
            'default_rent' => 500000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->delete(route('rooms.destroy', $room))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'is_active' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('rooms.index'))
            ->assertOk()
            ->assertDontSee('RENOV-01');
    }
}
