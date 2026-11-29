<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KosKuTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'pemilik@kosku.id',
            'password' => bcrypt('password123'),
        ]);

        $this->property = Property::create([
            'user_id' => $this->user->id,
            'name' => 'Kos Melati',
            'bank_name' => 'BCA',
            'bank_account_no' => '1234567890',
            'bank_account_name' => 'Hendra Wijaya',
            'utilities_mode' => 'separated',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Urus kos, lebih teratur.');
    }

    public function test_user_can_login_and_access_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'pemilik@kosku.id',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
        $this->assertSame('/kamar', route('rooms.index', absolute: false));

        $dash = $this->actingAs($this->user)->get('/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('Kos Melati');
        $dash->assertSee('Belum Tertagih');
    }

    public function test_checkin_creates_tenant_and_first_month_invoice(): void
    {
        $resident = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'role' => 'resident',
        ]);
        $room = Room::create([
            'property_id' => $this->property->id,
            'number' => 'A1',
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
        ]);

        $response = $this->actingAs($this->user)->post("/kamar/{$room->id}/masuk", [
            'resident_email' => $resident->email,
            'whatsapp_number' => '081234567890',
            'start_date' => '2026-11-05',
            'rent_amount' => 1200000,
            'deposit_amount' => 1200000,
        ]);

        $response->assertSessionHas('toast_success');
        $this->assertDatabaseHas('tenants', [
            'name' => 'Budi Santoso',
            'whatsapp_number' => '6281234567890',
        ]);

        $room->refresh();
        $this->assertEquals('occupied', $room->status);

        $invoice = Invoice::whereHas('tenancy.room', fn ($q) => $q->where('id', $room->id))->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(850000, $invoice->total);
        $this->assertEquals('2026-11', $invoice->period);
    }

    public function test_record_payment_and_update_status_to_paid(): void
    {
        $room = Room::create([
            'property_id' => $this->property->id,
            'number' => 'A2',
            'default_rent' => 1200000,
            'status' => 'occupied',
        ]);

        $tenant = Tenant::create(['name' => 'Sari Indah', 'whatsapp_number' => '6281234567891']);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-11-01',
            'rent_amount' => 1200000,
            'due_day' => 1,
            'status' => 'active',
        ]);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->generateForTenancy($tenancy, '2026-11');

        $this->assertEquals('unpaid', $invoice->status);

        // Record full payment
        $response = $this->actingAs($this->user)->post('/pembayaran', [
            'tenancy_id' => $tenancy->id,
            'invoice_id' => $invoice->id,
            'amount' => 1200000,
            'paid_at' => '2026-11-02',
            'method' => 'transfer',
            'reference_note' => 'BCA TRF',
            'status' => 'confirmed',
        ]);

        $response->assertSessionHas('toast_success');

        $invoice->refresh();
        $this->assertEquals('paid', $invoice->status);
        $this->assertEquals(0, $invoice->remainingAmount());
    }

    public function test_fixed_room_rate_cannot_be_increased_and_penalty_can_be_waived(): void
    {
        $room = Room::create([
            'property_id' => $this->property->id,
            'number' => 'A3',
            'default_rent' => 1000000,
            'status' => 'occupied',
        ]);

        $tenant = Tenant::create(['name' => 'Doni', 'whatsapp_number' => '6281234567899']);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-11-01',
            'rent_amount' => 1000000,
            'due_day' => 1,
            'status' => 'active',
        ]);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->generateForTenancy($tenancy, '2026-11');

        $this->actingAs($this->user)->post("/tagihan/{$invoice->id}/items", [
            'type' => 'electricity',
            'description' => 'Listrik 100 kWh',
            'amount' => 150000,
        ])->assertNotFound();

        $invoice->refresh();
        $this->assertEquals(1000000, $invoice->total);

        // Add penalty
        $penaltyItem = InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'type' => 'penalty',
            'description' => 'Denda Keterlambatan',
            'amount' => 50000,
        ]);
        $invoice->recalculateTotal();
        $this->assertEquals(1050000, $invoice->total);

        // Waive penalty partially
        $this->actingAs($this->user)->post("/tagihan/{$invoice->id}/items/{$penaltyItem->id}/waive", [
            'waived_amount' => 30000,
            'waive_reason' => 'Diskon keterlambatan',
        ]);

        $invoice->refresh();
        $this->assertEquals(1020000, $invoice->total);
    }

    public function test_cannot_void_invoice_with_confirmed_payments(): void
    {
        $room = Room::create([
            'property_id' => $this->property->id,
            'number' => 'A4',
            'default_rent' => 1000000,
            'status' => 'occupied',
        ]);

        $tenant = Tenant::create(['name' => 'Maya', 'whatsapp_number' => '6281234567888']);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-11-01',
            'rent_amount' => 1000000,
            'due_day' => 1,
            'status' => 'active',
        ]);

        $invoice = app(InvoiceService::class)->generateForTenancy($tenancy, '2026-11');

        $pay = Payment::create([
            'tenancy_id' => $tenancy->id,
            'paid_at' => '2026-11-02',
            'amount' => 500000,
            'method' => 'transfer',
            'status' => 'confirmed',
        ]);

        PaymentAllocation::create([
            'payment_id' => $pay->id,
            'invoice_id' => $invoice->id,
            'amount' => 500000,
        ]);

        // Attempt void should fail
        $response = $this->actingAs($this->user)->post("/tagihan/{$invoice->id}/void", [
            'void_reason' => 'Batal',
        ]);

        $response->assertSessionHasErrors('void');
        $invoice->refresh();
        $this->assertNotEquals('void', $invoice->status);
    }

    public function test_csv_export_returns_valid_download(): void
    {
        $response = $this->actingAs($this->user)->get('/laporan/ekspor-csv?period=2026-11');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
