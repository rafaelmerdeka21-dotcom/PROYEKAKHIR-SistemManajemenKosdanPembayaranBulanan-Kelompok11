<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\ResidentReport;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_can_send_a_report_that_only_their_property_owner_can_review(): void
    {
        [$owner, $resident, $tenancy] = $this->createActiveTenancy();

        $this->actingAs($resident)
            ->from(route('resident.section', ['section' => 'laporan']))
            ->post(route('resident.reports.store'), [
                'subject' => 'Lampu kamar mati',
                'message' => 'Lampu utama kamar perlu diganti.',
            ])
            ->assertRedirect(route('resident.section', ['section' => 'laporan']))
            ->assertSessionHas('toast_success');

        $report = ResidentReport::query()->firstOrFail();
        $this->assertSame($tenancy->id, $report->tenancy_id);
        $this->assertSame($resident->id, $report->resident_user_id);

        $this->actingAs($resident)
            ->get(route('resident.section', ['section' => 'laporan']))
            ->assertOk()
            ->assertSee('Lampu kamar mati')
            ->assertSee('Lampu utama kamar perlu diganti.');

        [, $otherResident, $otherTenancy] = $this->createActiveTenancy();
        ResidentReport::create([
            'tenancy_id' => $otherTenancy->id,
            'resident_user_id' => $otherResident->id,
            'subject' => 'Laporan privat',
            'message' => 'Pesan milik properti lain.',
        ]);

        $this->actingAs($owner)
            ->get(route('resident-reports.index'))
            ->assertOk()
            ->assertSee('Lampu kamar mati')
            ->assertSee('Lampu utama kamar perlu diganti.')
            ->assertSee('Kamar A-01')
            ->assertDontSee('Laporan privat');
    }

    public function test_resident_cannot_open_the_owner_report_inbox(): void
    {
        [, $resident] = $this->createActiveTenancy();

        $this->actingAs($resident)
            ->get(route('resident-reports.index'))
            ->assertForbidden();
    }

    /**
     * @return array{User, User, Tenancy}
     */
    private function createActiveTenancy(): array
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $property = Property::factory()->create(['user_id' => $owner->id]);
        $room = Room::create([
            'property_id' => $property->id,
            'number' => 'A-01',
            'default_rent' => 1000000,
            'status' => 'occupied',
            'is_active' => true,
        ]);
        $tenant = Tenant::create([
            'name' => $resident->name,
            'whatsapp_number' => '6281234567890',
        ]);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'resident_user_id' => $resident->id,
            'start_date' => now()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => now()->day,
            'status' => 'active',
        ]);

        return [$owner, $resident, $tenancy];
    }
}
