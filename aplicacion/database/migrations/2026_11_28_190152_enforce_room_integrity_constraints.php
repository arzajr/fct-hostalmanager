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
        Schema::table('rooms', function (Blueprint $table) {
            $table->unique(['establishment_id', 'number']);
        });

        Schema::table('room_types', function (Blueprint $table) {
            $table->unique(['establishment_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropUnique(['establishment_id', 'number']);
        });

        Schema::table('room_types', function (Blueprint $table) {
            $table->dropUnique(['establishment_id', 'name']);
        });
    }
};
