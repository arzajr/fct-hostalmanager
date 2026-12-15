<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedSmallInteger('guest_count')
                ->nullable()
                ->after('guest_id');
        });

        DB::table('reservations')
            ->whereNull('guest_count')
            ->update(['guest_count' => 1]);

        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedSmallInteger('guest_count')
                ->nullable(false)
                ->change();
        });

        DB::statement('
        ALTER TABLE reservations
        ADD CONSTRAINT chk_reservations_guest_count
        CHECK (guest_count >= 1)
    ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('
        ALTER TABLE reservations
        DROP CONSTRAINT chk_reservations_guest_count
    ');

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('guest_count');
        });
    }
};
