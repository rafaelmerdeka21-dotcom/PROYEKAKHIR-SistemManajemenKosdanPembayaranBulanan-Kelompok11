<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenancies', 'resident_user_id')) {
            Schema::table('tenancies', function (Blueprint $table): void {
                $table->foreignId('resident_user_id')
                    ->nullable()
                    ->after('tenant_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenancies', 'resident_user_id')) {
            Schema::table('tenancies', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('resident_user_id');
            });
        }
    }
};
