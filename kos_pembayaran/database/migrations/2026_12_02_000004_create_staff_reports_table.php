<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_reports')) {
            Schema::create('staff_reports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('property_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('subject', 150);
                $table->text('message');
                $table->string('status')->default('open');
                $table->text('owner_reply')->nullable();
                $table->foreignId('replied_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('replied_at')->nullable();
                $table->timestamps();
                $table->index(['property_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_reports');
    }
};
