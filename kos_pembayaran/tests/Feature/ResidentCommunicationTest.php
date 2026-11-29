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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentCommunicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mvp_whatsapp_bill_contains_breakdown_due_date_and_destination_account(): void
    {
        [$owner, $invoice] = $this->createInvoice();

        $response = $this->actingAs($owner)
            ->get(route('invoices.whatsapp', [$invoice, 'new_invoice']));

        $message = $this->messageFromRedirect($response->headers->get('Location'));

        $this->assertStringContainsString('Sewa kamar: Rp1.000.000', $message);
        $this->assertStringContainsString('Jatuh Tempo:', $message);
        $this->assertStringContainsString('BCA 1234567890 a.n KosKu', $message);
    }

    public function test_payment_confirmation_message_uses_the_confirmed_amount_and_remaining_balance(): void
    {
        [$owner, $invoice, $tenancy] = $this->createInvoice();
        $payment = Payment::create([
            'tenancy_id' => $tenancy->id,
            'target_invoice_id' => $invoice->id,
            'paid_at' => now()->subDay()->toDateString(),
            'amount' => 250000,
            'method' => 'transfer',
            'status' => 'confirmed',
            'source' => 'resident',
            'confirmed_at' => now(),
        ]);
        PaymentAllocation::create([
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => 250000,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('invoices.payments.whatsapp', [$invoice, $payment]));

        $message = $this->messageFromRedirect($response->headers->get('Location'));

        $this->assertStringContainsString('Rp250.000', $message);
        $this->assertStringContainsString('Rp750.000', $message);
        $this->assertStringNotContainsString('Rp0', $message);
    }

    public function test_message_template_screen_hides_the_available_variables_reference(): void
    {
        [$owner] = $this->createInvoice();

        $this->actingAs($owner)
            ->get(route('settings.templates'))
            ->assertOk()
            ->assertSee('Template Pesan WhatsApp')
            ->assertDontSee('Variabel Tersedia');
    }

    /**
     * @return array{User, Invoice, Tenancy}
     */
    private function createInvoice(): array
    {
        $owner = User::factory()->create();
        $property = Property::factory()->create([
            'user_id' => $owner->id,
            'bank_name' => 'BCA',
            'bank_account_no' => '1234567890',
            'bank_account_name' => 'KosKu',
        ]);
        $room = Room::create([
            'property_id' => $property->id,
            'number' => 'A-01',
            'default_rent' => 1000000,
            'status' => 'occupied',
            'is_active' => true,
        ]);
        $tenant = Tenant::create([
            'name' => 'Dina Penghuni',
            'whatsapp_number' => '6281234567890',
        ]);
        $tenancy = Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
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
            'description' => 'Sewa kamar',
            'amount' => 1000000,
        ]);

        return [$owner, $invoice, $tenancy];
    }

    private function messageFromRedirect(?string $location): string
    {
        $this->assertNotNull($location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $query['text'] ?? '';
    }
}
