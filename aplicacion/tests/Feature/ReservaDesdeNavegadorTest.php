<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservaDesdeNavegadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_huesped_puede_confirmar_una_reserva_de_dos_noches(): void
    {
        $entrada = today()->addDay();
        $fechas = [
            'entrada' => $entrada->toDateString(),
            'salida' => $entrada->copy()->addDays(2)->toDateString(),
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
            'operational_status' => 'active',
        ]);

        // La última noche que se cobra es la anterior a la salida.
        DB::table('room_rates')->insert([
            'room_type_id' => $tipoId,
            'price_per_night' => '60.00',
            'valid_from' => $fechas['entrada'],
            'valid_until' => $entrada->copy()->addDay()->toDateString(),
        ]);

        $formulario = $this->get(route('reservas.create', [
            'habitacionId' => $habitacionId,
            ...$fechas,
        ]));

        $formulario->assertOk();
        $formulario->assertViewIs('reservas.create');
        $formulario->assertViewHas('total', 120);

        $datosHuesped = [
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana@example.test',
            'phone' => '600000000',
        ];

        $respuesta = $this->post(
            route('reservas.store', ['habitacionId' => $habitacionId]),
            [...$fechas, ...$datosHuesped]
        );

        $respuesta->assertSessionHasNoErrors();
        $respuesta->assertRedirect(route('disponibilidad'));

        $this->assertDatabaseHas('guests', $datosHuesped);
        $huespedId = DB::table('guests')->where('email', $datosHuesped['email'])->value('id');

        $this->assertDatabaseHas('reservations', [
            'guest_id' => $huespedId,
            'room_id' => $habitacionId,
            'check_in' => $fechas['entrada'],
            'check_out' => $fechas['salida'],
            'status' => 'confirmed',
            'total_price' => '120.00',
        ]);

        $reservaId = DB::table('reservations')->where('guest_id', $huespedId)->value('id');
        $respuesta->assertSessionHas('confirmacion', "Reserva confirmada. Número de reserva: {$reservaId}.");
    }
}
