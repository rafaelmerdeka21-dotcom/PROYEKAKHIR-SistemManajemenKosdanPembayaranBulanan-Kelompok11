<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 150);
            $table->text('message');
            $table->string('status')->default('open');
            $table->timestamps();
            $table->index(['tenancy_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_reports');
    }
};
