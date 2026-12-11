<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;

class ReservaDesdeNavegadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_huesped_puede_confirmar_una_reserva_de_dos_noches(): void
    {
        config(['services.turnstile.enabled' => true]);

        Http::preventStrayRequests();

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' =>
            Http::response(['success' => true], 200),
        ]);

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
            [
                ...$fechas,
                ...$datosHuesped,
                'cf-turnstile-response' => 'token-de-prueba',
            ]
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

    public function test_no_se_crea_una_reserva_si_falla_la_conexion_con_turnstile(): void
    {
        config(['services.turnstile.enabled' => true]);

        Http::preventStrayRequests();

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' =>
            Http::failedConnection(),
        ]);

        $fechas = [
            'entrada' => today()->addDay()->toDateString(),
            'salida' => today()->addDays(3)->toDateString(),
        ];

        $datosHuesped = [
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana@example.test',
            'phone' => '600000000',
        ];

        $formulario = route('reservas.create', [
            'habitacionId' => 1,
            ...$fechas,
        ]);

        $respuesta = $this->from($formulario)->post(
            route('reservas.store', ['habitacionId' => 1]),
            [
                ...$fechas,
                ...$datosHuesped,
                'cf-turnstile-response' => 'token-de-prueba',
            ]
        );

        $respuesta->assertRedirect($formulario);

        $respuesta->assertSessionHasErrors([
            'cf-turnstile-response' =>
            'No se ha podido contactar con el servicio de verificación. Inténtalo de nuevo.',
        ]);

        $respuesta->assertSessionHasInput('email', $datosHuesped['email']);

        $this->assertDatabaseCount('guests', 0);
        $this->assertDatabaseCount('reservations', 0);
    }
}
