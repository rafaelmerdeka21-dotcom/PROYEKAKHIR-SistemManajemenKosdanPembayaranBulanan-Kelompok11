<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_proofs') && ! Schema::hasColumn('payment_proofs', 'file_data')) {
            Schema::table('payment_proofs', function (Blueprint $table): void {
                $table->longText('file_data')->nullable()->after('file_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_proofs') && Schema::hasColumn('payment_proofs', 'file_data')) {
            Schema::table('payment_proofs', function (Blueprint $table): void {
                $table->dropColumn('file_data');
            });
        }
    }
};
