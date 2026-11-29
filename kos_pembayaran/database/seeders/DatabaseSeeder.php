<?php

namespace Database\Seeders;

use App\Models\Deposit;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MessageTemplate;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PenaltyRule;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Owner User
        $user = User::updateOrCreate(
            ['email' => 'pemilik@kosku.id'],
            [
                'name' => 'Bapak Hendra (Pemilik)',
                'password' => Hash::make((string) env('ADMIN_PASSWORD', 'password123')),
            ]
        );

        // 2. Create Property "Kos Melati"
        $property = Property::updateOrCreate(
            ['user_id' => $user->id, 'name' => 'Kos Melati'],
            [
                'address' => 'Jl. Melati No. 12, Sleman, D.I. Yogyakarta',
                'timezone' => 'Asia/Jakarta',
                'bank_name' => 'BCA',
                'bank_account_no' => '1234567890',
                'bank_account_name' => 'Hendra Wijaya',
                'utilities_mode' => 'separated',
                'bill_creation_days' => 5,
                'is_active' => true,
            ]
        );

        // 2b. Second and final property
        Property::updateOrCreate(
            ['user_id' => $user->id, 'name' => 'Kos Mawar Indah'],
            [
                'address' => 'Jl. Kaliurang KM 5, Sleman',
                'timezone' => 'Asia/Jakarta',
                'bank_name' => 'Mandiri',
                'bank_account_no' => '9876543210',
                'bank_account_name' => 'Hendra Wijaya',
                'utilities_mode' => 'included',
                'bill_creation_days' => 5,
                'is_active' => true,
            ]
        );

        // 3. Penalty Rule for Kos Melati
        PenaltyRule::updateOrCreate(
            ['property_id' => $property->id],
            [
                'is_active' => true,
                'amount_per_day' => 10000,
                'grace_days' => 3,
                'max_days' => 5,
            ]
        );

        // 4. Message Templates
        foreach (MessageTemplate::getDefaultTemplates() as $type => $body) {
            MessageTemplate::updateOrCreate(
                ['property_id' => $property->id, 'type' => $type],
                ['body' => $body]
            );
        }

        // 5. Rooms & Tenancies
        $roomData = [
            ['number' => 'A1', 'rent' => 1200000, 'tenant' => 'Budi Santoso', 'phone' => '081234567890', 'due_day' => 5, 'status' => 'overdue'],
            ['number' => 'A2', 'rent' => 1200000, 'tenant' => 'Sari Indah', 'phone' => '081234567891', 'due_day' => 10, 'status' => 'paid'],
            ['number' => 'A3', 'rent' => 1200000, 'tenant' => 'Rina Marlina', 'phone' => '081234567892', 'due_day' => 28, 'status' => 'unpaid'],
            ['number' => 'A4', 'rent' => 1500000, 'tenant' => 'Eko Prasetyo', 'phone' => '081234567893', 'due_day' => 5, 'status' => 'partial'],
            ['number' => 'A5', 'rent' => 1000000, 'tenant' => null, 'phone' => null, 'due_day' => 1, 'status' => 'empty'],
            ['number' => 'B1', 'rent' => 1200000, 'tenant' => 'Doni Setiawan', 'phone' => '081234567894', 'due_day' => 15, 'status' => 'paid'],
            ['number' => 'B2', 'rent' => 1200000, 'tenant' => 'Maya Anggraini', 'phone' => '081234567895', 'due_day' => 5, 'status' => 'overdue'],
            ['number' => 'B3', 'rent' => 1000000, 'tenant' => null, 'phone' => null, 'due_day' => 1, 'status' => 'empty'],
        ];

        $currentPeriod = '2026-11';

        foreach ($roomData as $data) {
            $room = Room::updateOrCreate(
                ['property_id' => $property->id, 'number' => $data['number']],
                [
                    'default_rent' => $data['rent'],
                    'status' => $data['tenant'] ? 'occupied' : 'empty',
                    'is_active' => true,
                ]
            );

            if ($data['tenant']) {
                $tenant = Tenant::updateOrCreate(
                    ['name' => $data['tenant']],
                    ['whatsapp_number' => $data['phone']]
                );

                $tenancy = Tenancy::updateOrCreate(
                    ['room_id' => $room->id, 'tenant_id' => $tenant->id, 'status' => 'active'],
                    [
                        'start_date' => '2026-03-05',
                        'rent_amount' => $data['rent'],
                        'due_day' => $data['due_day'],
                        'deposit_amount' => $data['rent'],
                        'credit_balance' => 0,
                    ]
                );

                Deposit::firstOrCreate(
                    ['tenancy_id' => $tenancy->id],
                    [
                        'amount' => $data['rent'],
                        'received_at' => '2026-03-05',
                        'status' => 'held',
                    ]
                );

                // Create Invoice for Nov 2026
                $dueDate = Carbon::create(2026, 11, $data['due_day'])->format('Y-m-d');
                $issueDate = Carbon::parse($dueDate)->subDays(5)->format('Y-m-d');

                $invoice = Invoice::updateOrCreate(
                    ['tenancy_id' => $tenancy->id, 'period' => $currentPeriod],
                    [
                        'issue_date' => $issueDate,
                        'due_date' => $dueDate,
                        'status' => 'unpaid',
                        'total' => $data['rent'],
                    ]
                );

                InvoiceItem::firstOrCreate(
                    ['invoice_id' => $invoice->id, 'type' => 'rent'],
                    [
                        'description' => 'Sewa Kamar ' . $room->number . ' (November 2026)',
                        'amount' => $data['rent'],
                    ]
                );

                // Add special conditions for mock status
                if ($data['number'] === 'A1') {
                    // Overdue with electricity & penalty & partial payment
                    InvoiceItem::firstOrCreate(
                        ['invoice_id' => $invoice->id, 'type' => 'electricity'],
                        ['description' => 'Biaya Listrik', 'amount' => 150000]
                    );
                    InvoiceItem::firstOrCreate(
                        ['invoice_id' => $invoice->id, 'type' => 'penalty'],
                        ['description' => 'Denda Keterlambatan (5 hari @ Rp10.000)', 'amount' => 50000]
                    );
                    $invoice->recalculateTotal(); // 1.200.000 + 150.000 + 50.000 = 1.400.000

                    $pay = Payment::firstOrCreate(
                        ['tenancy_id' => $tenancy->id, 'amount' => 200000],
                        ['paid_at' => '2026-11-03', 'method' => 'transfer', 'status' => 'confirmed', 'confirmed_at' => now(), 'reference_note' => 'Cicilan pertama']
                    );
                    PaymentAllocation::firstOrCreate(
                        ['payment_id' => $pay->id, 'invoice_id' => $invoice->id],
                        ['amount' => 200000]
                    );
                    $invoice->refreshStatus();
                } elseif ($data['status'] === 'paid') {
                    $invoice->recalculateTotal();
                    $pay = Payment::firstOrCreate(
                        ['tenancy_id' => $tenancy->id, 'amount' => $invoice->total],
                        ['paid_at' => '2026-11-04', 'method' => 'transfer', 'status' => 'confirmed', 'confirmed_at' => now(), 'reference_note' => 'BCA TRF']
                    );
                    PaymentAllocation::firstOrCreate(
                        ['payment_id' => $pay->id, 'invoice_id' => $invoice->id],
                        ['amount' => $invoice->total]
                    );
                    $invoice->refreshStatus();
                } elseif ($data['status'] === 'partial') {
                    $invoice->recalculateTotal();
                    $pay = Payment::firstOrCreate(
                        ['tenancy_id' => $tenancy->id, 'amount' => 1000000],
                        ['paid_at' => '2026-11-05', 'method' => 'cash', 'status' => 'confirmed', 'confirmed_at' => now(), 'reference_note' => 'Titip tunai']
                    );
                    PaymentAllocation::firstOrCreate(
                        ['payment_id' => $pay->id, 'invoice_id' => $invoice->id],
                        ['amount' => 1000000]
                    );
                    $invoice->refreshStatus();
                } elseif ($data['status'] === 'overdue') {
                    $invoice->refreshStatus();
                }
            }
        }
    }
}
