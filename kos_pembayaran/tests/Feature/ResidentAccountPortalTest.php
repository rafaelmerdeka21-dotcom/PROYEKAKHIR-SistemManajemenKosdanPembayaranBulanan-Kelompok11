<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentAccountPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_portal_requires_login_and_only_shows_the_linked_tenancy(): void
    {
        [, $resident, , $invoice] = $this->createUnpaidInvoice('first@example.com', 'A-01', 'Sewa hunian pertama');
        $this->createUnpaidInvoice('second@example.com', 'B-01', 'Sewa hunian kedua');

        $this->get(route('resident.account'))->assertRedirect(route('login'));

        $this->actingAs($resident)
            ->get(route('resident.account'))
            ->assertOk()
            ->assertSee('Tagihan kamar A-01')
            ->assertDontSee('Sewa hunian kedua');

        $this->get(route('resident.section', ['section' => 'tagihan']))
            ->assertOk()
            ->assertSee('Sewa hunian pertama')
            ->assertDontSee('Sewa hunian kedua')
            ->assertDontSee('Kirim bukti transfer');

        $this->get('/penghuni/legacy-token')->assertNotFound();
        $this->assertSame('unpaid', $invoice->status);
    }

    public function test_unlinked_resident_sees_dashboard_features_and_section_navigation(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);

        $this->actingAs($resident)
            ->get(route('resident.account'))
            ->assertOk()
            ->assertSee('Semua urusan kos, satu dashboard')
            ->assertDontSee('Tagihan bulanan')
            ->assertDontSee('Pembayaran dan bukti transfer')
            ->assertDontSee('Laporan kepada pemilik')
            ->assertSee('aria-label="Navigasi penghuni"', false)
            ->assertSee('data-theme-icon="light"', false)
            ->assertSee('data-theme-icon="dark"', false)
            ->assertSee('images/logo.png', false)
            ->assertDontSee('home_work')
            ->assertDontSee('dark_mode')
            ->assertDontSee('material-symbols-outlined');

        $this->get(route('resident.section', ['section' => 'laporan']))
            ->assertOk()
            ->assertSee('Form laporan akan tersedia')
            ->assertDontSee('Tagihan bulanan')
            ->assertSee('aria-current="page"', false);

        $this->get('/penghuni/fitur-tidak-valid')->assertNotFound();
    }

    public function test_feedback_toast_has_a_manual_close_control(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);

        $this->actingAs($resident)
            ->withSession(['toast_success' => 'Akun berhasil dibuat.'])
            ->get(route('resident.account'))
            ->assertOk()
            ->assertSee('popover="manual"', false)
            ->assertSee('data-feedback-toast', false)
            ->assertSee('data-dismiss-feedback', false)
            ->assertSee('popovertargetaction="hide"', false)
            ->assertSee('Tutup notifikasi');
    }

    public function test_resident_can_upload_a_private_proof_for_their_active_invoice(): void
    {
        Storage::fake('local');
        [$owner, $resident, $tenancy, $invoice] = $this->createUnpaidInvoice('resident@example.com');

        $this->actingAs($resident)
            ->get(route('resident.section', ['section' => 'pembayaran']))
            ->assertOk()
            ->assertSee('Kirim bukti transfer')
            ->assertSee('JPG atau PNG')
            ->assertDontSee('Tagihan dan riwayat')
            ->assertDontSee('Lapor kepada pemilik')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('home_work')
            ->assertDontSee('dark_mode');

        $this->post(route('resident.account.proofs.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 1000000,
            'paid_at' => now()->toDateString(),
            'proofs' => [UploadedFile::fake()->image('transfer.png')],
        ])->assertRedirect(route('resident.section', ['section' => 'pembayaran']))
            ->assertSessionHas('toast_success');

        $payment = Payment::query()->where('tenancy_id', $tenancy->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('resident', $payment->source);
        $this->assertSame($invoice->id, $payment->target_invoice_id);

        $proof = PaymentProof::query()->where('payment_id', $payment->id)->firstOrFail();
        Storage::disk('local')->assertExists($proof->file_path);

        $this->post(route('payments.confirm', $payment))->assertForbidden();
        $this->get(route('payments.proofs.show', [$payment, $proof]))->assertForbidden();

        $this->actingAs($owner)
            ->get(route('payments.proofs.show', [$payment, $proof]))
            ->assertDownload();
    }

    public function test_assigned_staff_can_review_and_confirm_a_resident_uploaded_transfer(): void
    {
        Storage::fake('local');
        [$owner, $resident, , $invoice] = $this->createUnpaidInvoice('resident@example.com');

        $this->actingAs($resident)->post(route('resident.account.proofs.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 1000000,
            'paid_at' => now()->toDateString(),
            'proofs' => [UploadedFile::fake()->image('transfer.jpg')],
        ])->assertRedirect(route('resident.section', ['section' => 'pembayaran']));

        $payment = Payment::query()->where('target_invoice_id', $invoice->id)->firstOrFail();
        $proof = PaymentProof::query()->where('payment_id', $payment->id)->firstOrFail();
        $staff = User::factory()->create(['role' => 'staff']);
        $staff->assignedProperties()->attach($invoice->tenancy->room->property_id, [
            'assigned_by_user_id' => $owner->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Lihat bukti 1')
            ->assertSee('Konfirmasi pembayaran');

        $this->get(route('payments.proofs.show', [$payment, $proof]))->assertDownload();
        $this->from(route('invoices.show', $invoice))
            ->post(route('payments.confirm', $payment))
            ->assertSessionHas('toast_success');

        $this->assertSame('confirmed', $payment->fresh()->status);
    }

    public function test_owner_can_validate_a_resident_payment_and_mark_the_invoice_paid(): void
    {
        Storage::fake('local');
        [$owner, $resident, , $invoice] = $this->createUnpaidInvoice('resident@example.com');

        $this->actingAs($resident)->post(route('resident.account.proofs.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 1000000,
            'paid_at' => now()->toDateString(),
            'proofs' => [UploadedFile::fake()->image('transfer.jpg')],
        ])->assertRedirect(route('resident.section', ['section' => 'pembayaran']));

        $payment = Payment::query()->where('target_invoice_id', $invoice->id)->firstOrFail();

        $this->actingAs($owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Bukti transfer penghuni')
            ->assertSee('Konfirmasi pembayaran');

        $this->post(route('payments.confirm', $payment))
            ->assertSessionHas('toast_success');

        $this->assertSame('confirmed', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_owner_cannot_add_manual_costs_to_a_fixed_room_rate_invoice(): void
    {
        [$owner, , , $invoice] = $this->createUnpaidInvoice('resident@example.com');

        $this->actingAs($owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertDontSee('Tambah Biaya')
            ->assertDontSee('Tambah Biaya Tambahan');

        $this->post('/tagihan/'.$invoice->id.'/items', [
            'type' => 'electricity',
            'description' => 'Biaya listrik tambahan',
            'amount' => 150000,
        ])->assertNotFound();

        $this->assertSame(1000000, $invoice->fresh()->total);
        $this->assertSame(1, $invoice->items()->count());
    }

    public function test_owner_cannot_open_resident_feature_pages(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('resident.section', ['section' => 'laporan']))
            ->assertForbidden();
    }

    /**
     * @return array{User, User, Tenancy, Invoice}
     */
    private function createUnpaidInvoice(
        string $email = 'resident@example.com',
        string $roomNumber = 'A-01',
        string $description = 'Sewa hunian',
    ): array {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create([
            'email' => $email,
            'role' => 'resident',
        ]);
        $property = Property::factory()->create(['user_id' => $owner->id]);
        $room = Room::create([
            'property_id' => $property->id,
            'number' => $roomNumber,
            'default_rent' => 1000000,
            'status' => 'occupied',
            'is_active' => true,
        ]);
        $tenant = Tenant::create([
            'name' => 'Penghuni Uji',
            'whatsapp_number' => '6281234567890',
        ]);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'resident_user_id' => $resident->id,
            'start_date' => now()->startOfMonth()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => 1,
            'status' => 'active',
        ]);
        $invoice = Invoice::create([
            'tenancy_id' => $tenancy->id,
            'period' => now()->format('Y-m'),
            'issue_date' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->endOfMonth()->toDateString(),
            'status' => 'unpaid',
            'total' => 1000000,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'type' => 'rent',
            'description' => $description,
            'amount' => 1000000,
        ]);

        return [$owner, $resident, $tenancy, $invoice];
    }
}
