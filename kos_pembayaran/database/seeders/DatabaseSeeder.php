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
    }
}
