<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccesoReservaHabitacionOcupadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_enlace_de_una_habitacion_ocupada_redirige_a_la_busqueda_con_un_aviso(): void
    {
        $entrada = today()->addDay();
        $fechas = [
            'entrada' => $entrada->toDateString(),
            'salida' => $entrada->copy()->addDays(2)->toDateString(),
            'huespedes' => 2,
        ];

        $establecimientoId = DB::table('establishments')->insertGetId([
            'name' => 'Hotel Restaurante Las Vegas',
            'slug' => 'hotel-restaurante-las-vegas',
            'phone' => '600000001',
            'address' => 'Calle de prueba 1',
            'city' => 'Ribas de Sil',
            'postal_code' => '27310',
        ]);

        $tipoId = DB::table('room_types')->insertGetId([
            'establishment_id' => $establecimientoId,
            'name' => 'Doble',
            'capacity' => 2,
        ]);

        $habitacionId = DB::table('rooms')->insertGetId([
            'establishment_id' => $establecimientoId,
            'room_type_id' => $tipoId,
            'number' => '201',
        ]);

        $huespedId = DB::table('guests')->insertGetId([
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana@example.test',
            'phone' => '600000000',
        ]);

        DB::table('reservations')->insert([
            'guest_id' => $huespedId,
            'guest_count' => 1,
            'room_id' => $habitacionId,
            'check_in' => $fechas['entrada'],
            'check_out' => $fechas['salida'],
            'status' => 'confirmed',
            'total_price' => '120.00',
        ]);

        $respuesta = $this->get(
            "/habitaciones/{$habitacionId}/reservar?" . http_build_query($fechas)
        );

        $respuesta->assertRedirect(route('disponibilidad', $fechas));
        $respuesta->assertSessionHas('aviso', 'La habitación ya no está disponible para esas fechas.');
    }
}
