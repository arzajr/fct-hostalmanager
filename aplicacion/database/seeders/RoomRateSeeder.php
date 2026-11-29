<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $establishmentId = DB::table('establishments')
            ->where('slug', 'hotel-restaurante-las-vegas')
            ->value('id');

        $roomTypeId = DB::table('room_types')
            ->where('establishment_id', $establishmentId)
            ->where('name', 'Doble')
            ->value('id');

        $criterioBusqueda = [
            'room_type_id' => $roomTypeId,
            'valid_from' => '2026-01-01',
            'valid_until' => '2026-12-31',
        ];            

        $datosRoomRates = [
            'price_per_night' => 60,
        ];
        
        DB::table('room_rates')->updateOrInsert($criterioBusqueda, $datosRoomRates);
    }
}
