<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            ALTER TABLE reservations
            ADD CONSTRAINT chk_reservations_dates
            CHECK (check_out > check_in)
        ');
    }

    public function down(): void
    {
        DB::statement('
            ALTER TABLE reservations
            DROP CONSTRAINT chk_reservations_dates
        ');
    }
};
