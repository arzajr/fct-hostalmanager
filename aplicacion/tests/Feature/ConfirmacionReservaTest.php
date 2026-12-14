<?php

namespace Tests\Feature;

use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ConfirmacionReservaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_huesped_puede_revisar_y_confirmar_una_reserva_pendiente(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 18:00:00'));
        [$reservaId, $enlace] = $this->crearReservaPendienteConEnlace();

        // A las 18:00 el huésped abre el enlace para revisar su solicitud.
        $pagina = $this->get($enlace);

        $pagina->assertOk();
        $pagina->assertViewIs('reservas.confirmacion');
        $pagina->assertSeeText('Confirmar reserva');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'status' => 'pending',
            'confirmed_at' => null,
        ]);

        // Primer intento: el huésped confirma la reserva a las 18:04.
        $this->travelTo(Carbon::parse('2026-12-11 18:04:00'));

        $respuesta = $this->post($enlace);

        $respuesta->assertRedirect(route('disponibilidad'));
        $respuesta->assertSessionHas(
            'confirmacion',
            "Reserva confirmada. Número de reserva: {$reservaId}."
        );

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'status' => 'confirmed',
            'confirmed_at' => '2026-12-11 18:04:00',
        ]);

        // Segundo intento: un minuto después, vuelve a pulsar el botón.
        $this->travelTo(Carbon::parse('2026-12-11 18:05:00'));

        $segundoIntento = $this->post($enlace);

        $segundoIntento->assertRedirect(route('disponibilidad'));
        $segundoIntento->assertSessionHas(
            'aviso',
            'Esta solicitud ya no está pendiente de confirmación o su plazo ha finalizado.'
        );

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'status' => 'confirmed',
            'confirmed_at' => '2026-12-11 18:04:00',
        ]);
    }
    public function test_el_huesped_no_puede_confirmar_si_el_enlace_caduca_con_la_pagina_abierta(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 18:00:00'));
        [$reservaId, $enlace] = $this->crearReservaPendienteConEnlace();

        $this->travelTo(Carbon::parse('2026-12-11 18:09:00'));

        $pagina = $this->get($enlace);
        $pagina->assertOk();
        $pagina->assertSeeText('Confirmar reserva');

        $this->travelTo(Carbon::parse('2026-12-11 18:11:00'));

        $respuesta = $this->post($enlace);
        $respuesta->assertForbidden();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'status' => 'pending',
            'confirmed_at' => null,
        ]);

        $respuesta->assertViewIs('reservas.enlace-no-valido');
        $respuesta->assertSeeText('Este enlace ha caducado o no es válido');
    }

    public function test_la_reserva_no_se_puede_confirmar_en_el_instante_exacto_de_caducidad(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 18:00:00'));
        [$reservaId] = $this->crearReservaPendienteConEnlace();

        $this->travelTo(Carbon::parse('2026-12-11 18:10:00'));

        $confirmada = app(ReservationService::class)->confirmar($reservaId);

        $this->assertFalse($confirmada);
        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'status' => 'pending',
            'confirmed_at' => null,
        ]);
    }

    private function crearReservaPendienteConEnlace(): array
    {
        $this->seed();

        $habitacionId = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.number', '201')
            ->value('rooms.id');

        $huespedId = DB::table('guests')->insertGetId([
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana@example.test',
            'phone' => '600000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reservaId = app(ReservationService::class)->crear(
            $huespedId,
            $habitacionId,
            '2026-12-20',
            '2026-12-22',
            2
        );

        $caducidad = DB::table('reservations')
            ->where('id', $reservaId)
            ->value('confirmation_expires_at');

        $enlace = URL::temporarySignedRoute(
            'reservas.confirmacion.show',
            Carbon::parse($caducidad),
            ['reservaId' => $reservaId]
        );

        return [$reservaId, $enlace];
    }
}
