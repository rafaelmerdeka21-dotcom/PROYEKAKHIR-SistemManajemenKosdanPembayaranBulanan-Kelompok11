<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('active')->after('role');
            }
            if (! Schema::hasColumn('users', 'auth_version')) {
                $table->unsignedInteger('auth_version')->default(0);
            }
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }
        });

        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'recorded_by_user_id')) {
                $table->foreignId('recorded_by_user_id')->nullable()->after('tenancy_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('payments', 'confirmed_by_user_id')) {
                $table->foreignId('confirmed_by_user_id')->nullable()->after('recorded_by_user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('payments', 'target_invoice_id')) {
                $table->foreignId('target_invoice_id')->nullable()->after('confirmed_by_user_id')->constrained('invoices')->nullOnDelete();
            }
            if (! Schema::hasColumn('payments', 'source')) {
                $table->string('source')->default('owner')->after('status');
            }
        });

        if (! Schema::hasTable('staff_property_assignments')) {
            Schema::create('staff_property_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('property_id')->constrained()->cascadeOnDelete();
                $table->foreignId('assigned_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('assigned_at');
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'property_id']);
                $table->index(['user_id', 'revoked_at']);
                $table->index(['property_id', 'revoked_at']);
            });
        }

        if (! Schema::hasTable('staff_invitations')) {
            Schema::create('staff_invitations', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->index();
                $table->char('token_hash', 64)->unique();
                $table->foreignId('invited_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('status')->default('pending');
                $table->timestamp('expires_at');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('staff_invitation_properties')) {
            Schema::create('staff_invitation_properties', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('staff_invitation_id')->constrained()->cascadeOnDelete();
                $table->foreignId('property_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
            });
        }
        $this->ensureUniqueIndex(
            'staff_invitation_properties',
            ['staff_invitation_id', 'property_id'],
            'staff_invite_properties_unique',
        );

        if (! Schema::hasTable('resident_access_links')) {
            Schema::create('resident_access_links', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
                $table->char('token_hash', 64)->unique();
                $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->index(['tenancy_id', 'revoked_at']);
            });
        }

        if (! Schema::hasTable('payment_proofs')) {
            Schema::create('payment_proofs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
                $table->string('file_path');
                $table->string('mime_type', 100);
                $table->timestamps();
            });
        }
    }

    private function ensureUniqueIndex(string $tableName, array $columns, string $indexName): void
    {
        $indexExists = collect(Schema::getIndexes($tableName))
            ->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === $columns);

        if (! $indexExists) {
            Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
                $table->unique($columns, $indexName);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('resident_access_links');
        Schema::dropIfExists('staff_invitation_properties');
        Schema::dropIfExists('staff_invitations');
        Schema::dropIfExists('staff_property_assignments');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recorded_by_user_id');
            $table->dropConstrainedForeignId('confirmed_by_user_id');
            $table->dropConstrainedForeignId('target_invoice_id');
            $table->dropColumn('source');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['status', 'auth_version', 'last_login_at']);
        });
    }
};
