<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use App\Mail\ConfirmacionReservaMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Carbon;
use Symfony\Component\Mailer\Exception\TransportException;

class ReservaDesdeNavegadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_huesped_puede_solicitar_una_reserva_de_dos_noches(): void
    {

        $this->travelTo(now()->startOfSecond());
        Mail::fake();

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
        $formulario->assertViewHas('numeroHuespedes', 2);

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
            'guest_count' => 2,
            'room_id' => $habitacionId,
            'check_in' => $fechas['entrada'],
            'check_out' => $fechas['salida'],
            'status' => 'pending',
            'confirmation_expires_at' => now()->addMinutes(10)->toDateTimeString(),
            'confirmed_at' => null,
            'total_price' => '120.00',
            'created_at' => now()->toDateTimeString(),
        ]);

        $reservaId = DB::table('reservations')->where('guest_id', $huespedId)->value('id');

        Mail::assertSent(ConfirmacionReservaMail::class, 1);

        Mail::assertSent(
            ConfirmacionReservaMail::class,
            function (ConfirmacionReservaMail $correo) use ($datosHuesped, $reservaId) {
                return $correo->hasTo($datosHuesped['email'])
                    && $correo->reservaId === $reservaId;
            }
        );

        $respuesta->assertSessionHas('confirmacion', "Hemos recibido tu solicitud de reserva. Dispones de 10 minutos para confirmarla mediante el enlace enviado a tu correo electrónico.");
    }

    public function test_no_se_crea_una_reserva_si_falla_la_conexion_con_turnstile(): void
    {

        Mail::fake();

        config(['services.turnstile.enabled' => true]);

        Http::preventStrayRequests();

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' =>
            Http::failedConnection(),
        ]);

        $fechas = [
            'entrada' => today()->addDay()->toDateString(),
            'salida' => today()->addDays(3)->toDateString(),
            'huespedes' => 2,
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
        Mail::assertNothingSent();
    }

    public function test_un_fallo_incierto_de_correo_conserva_la_reserva_pendiente(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 18:00:00'));
        $this->seed();

        config(['services.turnstile.enabled' => false]);

        $habitacionId = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.number', '201')
            ->value('rooms.id');

        $fechas = [
            'entrada' => '2026-12-20',
            'salida' => '2026-12-22',
            'huespedes' => 2,
        ];

        $email = 'ana@example.test';

        $envio = \Mockery::mock(PendingMail::class);
        $envio->shouldReceive('send')
            ->once()
            ->with(\Mockery::type(ConfirmacionReservaMail::class))
            ->andThrow(new TransportException('Se perdió la conexión con el servidor de correo.'));

        Mail::shouldReceive('to')
            ->once()
            ->with($email)
            ->andReturn($envio);

        $respuesta = $this->post(
            route('reservas.store', ['habitacionId' => $habitacionId]),
            [
                ...$fechas,
                'first_name' => 'Ana',
                'last_name' => 'Prueba',
                'email' => $email,
                'phone' => '600000000',
            ]
        );

        $respuesta->assertRedirect(route('disponibilidad', $fechas));
        $respuesta->assertSessionHas('aviso');
        $respuesta->assertSessionMissing('confirmacion');

        $huespedId = DB::table('guests')->where('email', $email)->value('id');

        $this->assertDatabaseHas('reservations', [
            'guest_id' => $huespedId,
            'room_id' => $habitacionId,
            'check_in' => $fechas['entrada'],
            'check_out' => $fechas['salida'],
            'status' => 'pending',
            'created_at' => '2026-12-11 18:00:00',
            'confirmation_expires_at' => '2026-12-11 18:10:00',
            'confirmed_at' => null,
        ]);
    }

    public function test_un_rechazo_smtp_550_cancela_la_solicitud_y_libera_la_habitacion(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 18:00:00'));
        $this->seed();

        config(['services.turnstile.enabled' => false]);

        $habitacionId = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.number', '201')
            ->value('rooms.id');

        $fechas = [
            'entrada' => '2026-12-20',
            'salida' => '2026-12-22',
            'huespedes' => 2,
        ];

        $email = 'ana@example.test';

        $envio = \Mockery::mock(PendingMail::class);
        $envio->shouldReceive('send')
            ->once()
            ->with(\Mockery::type(ConfirmacionReservaMail::class))
            ->andThrow(new \Symfony\Component\Mailer\Exception\UnexpectedResponseException(
                'El servidor SMTP ha rechazado el envío.',
                550
            ));

        Mail::shouldReceive('to')
            ->once()
            ->with($email)
            ->andReturn($envio);

        $respuesta = $this->post(
            route('reservas.store', ['habitacionId' => $habitacionId]),
            [
                ...$fechas,
                'first_name' => 'Ana',
                'last_name' => 'Prueba',
                'email' => $email,
                'phone' => '600000000',
            ]
        );

        $respuesta->assertRedirect(route('disponibilidad', $fechas));
        $respuesta->assertSessionHas(
            'aviso',
            'El servidor de correo ha rechazado el envío. La solicitud se ha cancelado. Puedes volver a consultar la disponibilidad.'
        );
        $respuesta->assertSessionMissing('confirmacion');

        $huespedId = DB::table('guests')->where('email', $email)->value('id');

        $this->assertDatabaseHas('reservations', [
            'guest_id' => $huespedId,
            'room_id' => $habitacionId,
            'check_in' => $fechas['entrada'],
            'check_out' => $fechas['salida'],
            'status' => 'cancelled',
            'confirmed_at' => null,
            'confirmation_expires_at' => '2026-12-11 18:10:00',
        ]);

        $disponibilidad = app(\App\Services\RoomAvailabilityService::class);

        $this->assertTrue(
            $disponibilidad->estaDisponible($habitacionId, $fechas['entrada'], $fechas['salida'])
        );
    }
}
