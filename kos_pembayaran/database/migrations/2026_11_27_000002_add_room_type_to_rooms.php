<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            $table->string('room_type', 30)->nullable()->after('number');
        });

        DB::table('rooms')->where('default_rent', 500000)->update(['room_type' => 'economical']);
        DB::table('rooms')->where('default_rent', 850000)->update(['room_type' => 'regular']);
        DB::table('rooms')->where('default_rent', 1400000)->update(['room_type' => 'exclusive']);
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            $table->dropColumn('room_type');
        });
    }
};
