<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_only_shows_assigned_rooms_and_hides_owner_financial_summary(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create(['role' => 'staff']);
        $assignedProperty = Property::factory()->create(['user_id' => $owner->id, 'name' => 'Hunian Ditugaskan']);
        $unassignedProperty = Property::factory()->create(['user_id' => $owner->id, 'name' => 'Hunian Rahasia']);
        $staff->assignedProperties()->attach($assignedProperty->id, [
            'assigned_by_user_id' => $owner->id,
            'assigned_at' => now(),
        ]);

        $assignedRoom = $this->createRoomWithTenancy($assignedProperty, 'A-01', 'Penghuni Ditugaskan');
        $this->createRoomWithTenancy($unassignedProperty, 'B-99', 'Penghuni Rahasia');
        Invoice::create([
            'tenancy_id' => $assignedRoom->activeTenancy->id,
            'period' => now()->format('Y-m'),
            'issue_date' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->endOfMonth()->toDateString(),
            'status' => 'unpaid',
            'total' => 1000000,
        ]);

        $response = $this->actingAs($staff)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('data-desktop-navigation', false)
            ->assertSee('aria-label="Perluas navigasi"', false)
            ->assertSee('aria-label="Navigasi dashboard"', false)
            ->assertSee('Lainnya')
            ->assertDontSee('material-symbols-outlined')
            ->assertSee('Hunian Ditugaskan')
            ->assertSee('A-01')
            ->assertDontSee('Hunian Rahasia')
            ->assertDontSee('B-99')
            ->assertDontSee('Penghuni Rahasia')
            ->assertDontSee('Belum Tertagih')
            ->assertDontSee('Rp1.000.000');

        $this->get(route('dashboard', ['period' => '9999-12']))
            ->assertOk()
            ->assertSee(\App\Services\InvoiceService::formatIndonesianPeriod(now()->format('Y-m')));
    }

    public function test_staff_cannot_view_an_invoice_from_an_unassigned_property_or_owner_pages(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create(['role' => 'staff']);
        $assignedProperty = Property::factory()->create(['user_id' => $owner->id]);
        $otherProperty = Property::factory()->create(['user_id' => $owner->id]);
        $staff->assignedProperties()->attach($assignedProperty->id, [
            'assigned_by_user_id' => $owner->id,
            'assigned_at' => now(),
        ]);
        $foreignRoom = $this->createRoomWithTenancy($otherProperty, 'C-01', 'Penghuni Lain');
        $invoice = Invoice::create([
            'tenancy_id' => $foreignRoom->activeTenancy->id,
            'period' => now()->format('Y-m'),
            'issue_date' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->endOfMonth()->toDateString(),
            'status' => 'unpaid',
            'total' => 1000000,
        ]);

        $this->actingAs($staff)
            ->get(route('invoices.show', $invoice))
            ->assertForbidden();

        $this->get(route('rooms.index'))->assertForbidden();
    }

    public function test_staff_can_only_record_and_confirm_their_own_cash_payments(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $property = Property::factory()->create(['user_id' => $owner->id]);
        foreach ([$staff, $otherStaff] as $assignedStaff) {
            $assignedStaff->assignedProperties()->attach($property->id, [
                'assigned_by_user_id' => $owner->id,
                'assigned_at' => now(),
            ]);
        }
        $room = $this->createRoomWithTenancy($property, 'D-01', 'Penghuni Uji');
        $invoice = Invoice::create([
            'tenancy_id' => $room->activeTenancy->id,
            'period' => now()->format('Y-m'),
            'issue_date' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->endOfMonth()->toDateString(),
            'status' => 'unpaid',
            'total' => 1000000,
        ]);
        $paymentDetails = [
            'tenancy_id' => $room->activeTenancy->id,
            'invoice_id' => $invoice->id,
            'amount' => 1000000,
            'paid_at' => now()->toDateString(),
            'status' => 'pending',
        ];

        $this->actingAs($staff)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Pembayaran petugas dicatat sebagai tunai')
            ->assertSee('<input type="hidden" name="method" value="cash">', false)
            ->assertDontSee('Tambah Biaya')
            ->assertDontSee('Kirim Tagihan WA');

        $this->actingAs($staff)
            ->from(route('invoices.show', $invoice))
            ->post(route('payments.store'), $paymentDetails + ['method' => 'transfer'])
            ->assertSessionHasErrors('method');

        $this->post(route('payments.store'), $paymentDetails + ['method' => 'cash'])
            ->assertRedirect(route('invoices.show', $invoice));

        $payment = Payment::query()->where('tenancy_id', $room->activeTenancy->id)->firstOrFail();
        $this->assertSame($staff->id, $payment->recorded_by_user_id);

        $this->actingAs($otherStaff)
            ->post(route('payments.confirm', $payment))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('payments.confirm', $payment))
            ->assertSessionHas('toast_success');

        $this->assertSame('confirmed', $payment->fresh()->status);
        $this->assertSame($staff->id, $payment->fresh()->confirmed_by_user_id);
    }

    public function test_staff_and_inactive_accounts_cannot_use_the_owner_api(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'email' => 'staff@example.test',
            'password' => bcrypt('password123'),
        ]);
        $this->postJson('/api/v1/login', [
            'email' => $staff->email,
            'password' => 'password123',
        ])->assertUnauthorized();

        $owner = User::factory()->create([
            'email' => 'owner@example.test',
            'password' => bcrypt('password123'),
        ]);
        $tokenResponse = $this->postJson('/api/v1/login', [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertOk();
        $token = $tokenResponse->json('data.token');

        $owner->update(['status' => 'inactive']);
        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    }

    private function createRoomWithTenancy(Property $property, string $roomNumber, string $tenantName): Room
    {
        $room = Room::create([
            'property_id' => $property->id,
            'number' => $roomNumber,
            'default_rent' => 1000000,
            'status' => 'occupied',
            'is_active' => true,
        ]);
        $tenant = Tenant::create([
            'name' => $tenantName,
            'whatsapp_number' => '6281234567890',
        ]);
        Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => 1,
            'status' => 'active',
        ]);

        return $room->load('activeTenancy');
    }
}
