<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('resident_reports')) {
            Schema::table('resident_reports', function (Blueprint $table): void {
                if (! Schema::hasColumn('resident_reports', 'owner_reply')) {
                    $table->text('owner_reply')->nullable()->after('status');
                }
                if (! Schema::hasColumn('resident_reports', 'replied_by_user_id')) {
                    $table->foreignId('replied_by_user_id')->nullable()->after('owner_reply')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('resident_reports', 'replied_at')) {
                    $table->timestamp('replied_at')->nullable()->after('replied_by_user_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('resident_reports')) {
            Schema::table('resident_reports', function (Blueprint $table): void {
                if (Schema::hasColumn('resident_reports', 'replied_by_user_id')) {
                    $table->dropConstrainedForeignId('replied_by_user_id');
                }
                if (Schema::hasColumn('resident_reports', 'owner_reply')) {
                    $table->dropColumn('owner_reply');
                }
                if (Schema::hasColumn('resident_reports', 'replied_at')) {
                    $table->dropColumn('replied_at');
                }
            });
        }
    }
};
