<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentAccountFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_in_links_a_previously_registered_resident_account(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create([
            'name' => 'Dina Penghuni',
            'email' => 'dina@example.com',
            'role' => 'resident',
        ]);
        $room = $this->createRoom($owner, 'A-01');

        $this->actingAs($owner)
            ->get(route('tenancies.create', $room))
            ->assertOk()
            ->assertSee('Email akun Penghuni')
            ->assertSee('mendaftar terlebih dahulu');

        $this->actingAs($owner)
            ->post(route('tenancies.store', $room), [
                'resident_email' => $resident->email,
                'whatsapp_number' => '081234567890',
                'start_date' => now()->toDateString(),
                'rent_amount' => 1000000,
                'deposit_amount' => 0,
            ])
            ->assertRedirect();

        $tenancy = Tenancy::query()->where('room_id', $room->id)->firstOrFail();

        $this->assertSame($resident->id, $tenancy->resident_user_id);
        $this->assertSame(850000, $tenancy->rent_amount);
        $this->assertSame('Dina Penghuni', $tenancy->tenant->name);

        $this->actingAs($resident)
            ->get(route('resident.account'))
            ->assertOk()
            ->assertSee('Tagihan kamar A-01')
            ->assertSee('dina@example.com')
            ->assertDontSee('Tagihan dan riwayat');

        $this->get(route('resident.section', ['section' => 'tagihan']))
            ->assertOk()
            ->assertSee('Tagihan dan riwayat')
            ->assertSee('Sewa');
    }

    public function test_resident_account_cannot_be_linked_to_two_active_tenancies(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create(['role' => 'resident']);
        $firstRoom = $this->createRoom($owner, 'A-01');
        $secondRoom = $this->createRoom($owner, 'A-02');

        foreach ([$firstRoom, $secondRoom] as $room) {
            $response = $this->actingAs($owner)->post(route('tenancies.store', $room), [
                'resident_email' => $resident->email,
                'whatsapp_number' => '081234567890',
                'start_date' => now()->toDateString(),
                'rent_amount' => 1000000,
                'deposit_amount' => 0,
            ]);

            if ($room->is($firstRoom)) {
                $response->assertRedirect();
            } else {
                $response->assertSessionHasErrors('resident_email');
            }
        }

        $this->assertSame(1, Tenancy::query()->where('resident_user_id', $resident->id)->where('status', 'active')->count());
    }

    public function test_resident_account_can_be_linked_without_email_verification(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $room = $this->createRoom($owner, 'A-01');

        $this->actingAs($owner)
            ->post(route('tenancies.store', $room), [
                'resident_email' => $resident->email,
                'whatsapp_number' => '081234567890',
                'start_date' => now()->toDateString(),
                'rent_amount' => 1000000,
                'deposit_amount' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tenancies', [
            'room_id' => $room->id,
            'resident_user_id' => $resident->id,
        ]);
    }

    public function test_owner_can_link_a_registered_account_to_an_existing_active_tenancy(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create(['role' => 'resident']);
        $room = $this->createRoom($owner, 'A-01');
        $tenant = Tenant::create([
            'name' => 'Nama Lama',
            'whatsapp_number' => '6281234567890',
        ]);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => now()->day,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->post(route('tenancies.resident-account.link', $tenancy), [
                'resident_email' => $resident->email,
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame($resident->id, $tenancy->fresh()->resident_user_id);
    }

    public function test_owner_can_link_an_unverified_account_to_an_existing_active_tenancy(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $room = $this->createRoom($owner, 'A-01');
        $tenant = Tenant::create([
            'name' => 'Penghuni Kos',
            'whatsapp_number' => '6281234567890',
        ]);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => now()->day,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->post(route('tenancies.resident-account.link', $tenancy), [
                'resident_email' => $resident->email,
            ])
            ->assertSessionHas('toast_success');

        $this->assertSame($resident->id, $tenancy->fresh()->resident_user_id);
    }

    public function test_owner_cannot_link_an_account_to_another_owners_tenancy(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $otherOwner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create(['role' => 'resident']);
        $room = $this->createRoom($otherOwner, 'B-01');
        $tenant = Tenant::create([
            'name' => 'Penghuni Kos Lain',
            'whatsapp_number' => '6281234567890',
        ]);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => now()->day,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->post(route('tenancies.resident-account.link', $tenancy), [
                'resident_email' => $resident->email,
            ])
            ->assertForbidden();

        $this->assertNull($tenancy->fresh()->resident_user_id);
    }

    public function test_unlinked_resident_sees_dashboard_and_legacy_urls_redirect(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);

        $this->actingAs($resident)
            ->get(route('resident.account'))
            ->assertOk()
            ->assertSee('Semua urusan kos, satu dashboard')
            ->assertSee('Belum terhubung')
            ->assertDontSee('Hubungi pemilik kos');

        $this->actingAs($resident)
            ->get('/akun-penghuni')
            ->assertRedirect(route('resident.account'));
        $this->get('/penghuni/legacy-token')->assertNotFound();
    }

    private function createRoom(User $owner, string $number): Room
    {
        $property = Property::factory()->create(['user_id' => $owner->id]);

        return Room::create([
            'property_id' => $property->id,
            'number' => $number,
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
            'is_active' => true,
        ]);
    }
}
