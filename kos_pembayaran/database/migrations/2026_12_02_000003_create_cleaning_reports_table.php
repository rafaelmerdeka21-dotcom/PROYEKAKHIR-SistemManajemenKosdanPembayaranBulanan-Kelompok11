<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cleaning_reports')) {
            Schema::create('cleaning_reports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('property_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_user_id')->constrained('users')->cascadeOnDelete();
                $table->date('cleaned_at');
                $table->string('area', 150)->nullable();
                $table->text('notes')->nullable();
                $table->string('file_path');
                $table->longText('file_data')->nullable();
                $table->string('mime_type', 100);
                $table->timestamps();
                $table->index(['property_id', 'cleaned_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_reports');
    }
};
