<?php

namespace Tests\Feature;

use App\Services\RoomAvailabilityService;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DisponibilidadHabitacionTest extends TestCase
{
    use RefreshDatabase;

    public static function escenariosDisponibilidad(): array
    {
        return [
            'Pendiente vigente' => ['pending', 10, false],
            'Pendiente caducada' => ['pending', -1, true],
            'Pendiente con caducidad exacta' => ['pending', 0, true],
            'Confirmada con plazo vencido' => ['confirmed', -1, false],
            'Confirmada sin fecha de caducidad' => ['confirmed', null, false],
            'Cancelada con plazo vigente' => ['cancelled', 10, true],
        ];
    }

    #[DataProvider('escenariosDisponibilidad')]
    public function test_disponibilidad_segun_estado_y_caducidad(
        string $estado,
        ?int $minutos,
        bool $disponibilidadEsperada
    ): void {
        $this->travelTo(now()->startOfSecond());

        $caducidad = $minutos === null
            ? null
            : now()->addMinutes($minutos);

        $habitacionId = $this->crearReserva($estado, $caducidad);

        $servicio = new RoomAvailabilityService();

        $disponible = $servicio->estaDisponible(
            $habitacionId,
            '2026-12-20',
            '2026-12-22'
        );

        $this->assertSame($disponibilidadEsperada, $disponible);
    }

    public function test_la_busqueda_muestra_cuando_reintentar_si_una_reserva_pendiente_bloquea_la_unica_habitacion(): void
    {
        $ahora = \Illuminate\Support\Carbon::parse('2026-12-11 18:00:35', 'Europe/Madrid')
            ->setTimezone(config('app.timezone'));

        $this->travelTo($ahora);

        $habitacionId = $this->crearReserva('pending', now()->addMinutes(10));

        // Dejamos una única habitación operativa para esta búsqueda.
        DB::table('rooms')
            ->where('id', '!=', $habitacionId)
            ->update(['operational_status' => 'maintenance']);

        $respuesta = $this->get(route('disponibilidad', [
            'entrada' => '2026-12-20',
            'salida' => '2026-12-22',
            'huespedes' => 2,
        ]));

        $respuesta->assertOk();
        $respuesta->assertViewHas('disponibles', []);
        $respuesta->assertSeeText('Puedes volver a consultar la disponibilidad a partir de las');
        $respuesta->assertSeeText('18:10:35');
    }

    public function test_la_busqueda_no_sugiere_reintentar_si_la_unica_habitacion_tiene_una_reserva_confirmada(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 18:00:00'));

        $habitacionId = $this->crearReserva('confirmed', now()->addMinutes(10));

        DB::table('rooms')
            ->where('id', '!=', $habitacionId)
            ->update(['operational_status' => 'maintenance']);

        $respuesta = $this->get(route('disponibilidad', [
            'entrada' => '2026-12-20',
            'salida' => '2026-12-22',
            'huespedes' => 2,
        ]));

        $respuesta->assertOk();
        $respuesta->assertViewHas('disponibles', []);
        $respuesta->assertSeeText('Prueba con otras fechas.');
        $respuesta->assertDontSeeText('Puedes volver a consultar la disponibilidad a partir de las');
    }

    private function crearReserva(string $estado, ?DateTimeInterface $caducidad): int
    {
        $this->seed();

        $habitacionId = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.number', '201')
            ->value('rooms.id');

        $huespedId = DB::table('guests')->insertGetId([
            'first_name' => 'Manuel',
            'last_name' => 'Prueba',
            'email' => 'manuel@example.com',
            'phone' => '600123456',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('reservations')->insert([
            'guest_id' => $huespedId,
            'guest_count' => 1,
            'room_id' => $habitacionId,
            'check_in' => '2026-12-20',
            'check_out' => '2026-12-22',
            'status' => $estado,
            'confirmation_expires_at' => $caducidad,
            'confirmed_at' => null,
            'total_price' => 120,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $habitacionId;
    }
}
