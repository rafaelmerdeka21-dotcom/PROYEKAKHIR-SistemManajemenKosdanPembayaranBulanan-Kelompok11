<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('bank_name')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('utilities_mode')->default('included'); // 'included' | 'separated'
            $table->unsignedInteger('bill_creation_days')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('penalty_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('amount_per_day')->default(5000);
            $table->unsignedInteger('grace_days')->default(3);
            $table->unsignedInteger('max_days')->default(5);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('number');
            $table->unsignedInteger('default_rent')->default(1000000);
            $table->string('status')->default('empty'); // 'empty' | 'occupied'
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('whatsapp_number');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('rent_amount');
            $table->unsignedTinyInteger('due_day');
            $table->unsignedInteger('deposit_amount')->default(0);
            $table->unsignedInteger('credit_balance')->default(0);
            $table->string('status')->default('active'); // 'active' | 'ended'
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->date('received_at');
            $table->string('status')->default('held'); // 'held' | 'refunded' | 'deducted'
            $table->timestamp('settled_at')->nullable();
            $table->text('settlement_note')->nullable();
            $table->unsignedInteger('deducted_amount')->default(0);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7); // YYYY-MM
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status')->default('unpaid'); // 'unpaid' | 'partial' | 'paid' | 'overdue' | 'void'
            $table->unsignedInteger('total')->default(0);
            $table->boolean('is_handled')->default(false);
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenancy_id', 'period']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // 'rent' | 'electricity' | 'water' | 'penalty' | 'other' | 'adjustment'
            $table->string('description');
            $table->integer('amount');
            $table->unsignedInteger('waived_amount')->default(0);
            $table->string('waive_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->date('paid_at');
            $table->unsignedInteger('amount');
            $table->string('method')->default('transfer'); // 'transfer' | 'cash'
            $table->string('status')->default('confirmed'); // 'pending' | 'confirmed' | 'cancelled'
            $table->string('reference_note')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->timestamps();
        });

        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type'); // 'new_invoice' | 'due_reminder' | 'overdue_reminder' | 'payment_confirmation'
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->timestamp('opened_at');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->string('action');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('reminder_logs');
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('tenancies');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('penalty_rules');
        Schema::dropIfExists('properties');
    }
};
