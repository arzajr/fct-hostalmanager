<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\ReservationService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CapacidadHabitacionTest extends TestCase
{
    use RefreshDatabase;

    private int $habitacionId;
    private int $huespedId;
    private ReservationService $reservas;
    private string $entrada;
    private string $salida;


    protected function setUp(): void
    {
        parent::setUp();

        $this->reservas = app(ReservationService::class);

        $entrada = today()->addDay();

        $this->entrada = $entrada->toDateString();
        $this->salida = $entrada->copy()->addDays(2)->toDateString();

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

        $this->habitacionId = DB::table('rooms')->insertGetId([
            'establishment_id' => $establecimientoId,
            'room_type_id' => $tipoId,
            'number' => '201',
            'operational_status' => 'active',
        ]);

        DB::table('room_rates')->insert([
            'room_type_id' => $tipoId,
            'price_per_night' => '60.00',
            'valid_from' => $this->entrada,
            'valid_until' => $entrada->copy()->addDay()->toDateString(),
        ]);

        $this->huespedId = DB::table('guests')->insertGetId([
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana@example.test',
            'phone' => '600000000',
        ]);
    }

    public function test_se_puede_reservar_una_habitacion_doble_para_un_huesped(): void
    {
        $reservaId = $this->reservas->crear(
            $this->huespedId,
            $this->habitacionId,
            $this->entrada,
            $this->salida,
            1
        );

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'guest_id' => $this->huespedId,
            'room_id' => $this->habitacionId,
            'guest_count' => 1,
            'status' => 'pending',
            'total_price' => '120.00',
        ]);
    }

    public function test_se_puede_reservar_una_habitacion_doble_para_dos_huespedes(): void
    {
        $reservaId = $this->reservas->crear(
            $this->huespedId,
            $this->habitacionId,
            $this->entrada,
            $this->salida,
            2
        );

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'guest_id' => $this->huespedId,
            'room_id' => $this->habitacionId,
            'guest_count' => 2,
            'status' => 'pending',
            'total_price' => '120.00',
        ]);
    }

    public function test_no_se_puede_superar_la_capacidad_de_la_habitacion(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'El número de huéspedes supera la capacidad de la habitación.'
        );

        try {
            $this->reservas->crear(
                $this->huespedId,
                $this->habitacionId,
                $this->entrada,
                $this->salida,
                3
            );
        } finally {
            $this->assertDatabaseCount('reservations', 0);
        }
    }

    public function test_no_se_puede_reservar_con_cero_huespedes(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'El número de huéspedes debe ser al menos uno.'
        );

        try {
            $this->reservas->crear(
                $this->huespedId,
                $this->habitacionId,
                $this->entrada,
                $this->salida,
                0
            );
        } finally {
            $this->assertDatabaseCount('reservations', 0);
        }
    }

    public function test_la_busqueda_excluye_habitaciones_con_capacidad_insuficiente(): void
    {
        $respuesta = $this->get(route('disponibilidad', [
            'entrada' => $this->entrada,
            'salida' => $this->salida,
            'huespedes' => 3,
        ]));

        $respuesta->assertOk();
        $respuesta->assertViewHas('disponibles', []);
        $respuesta->assertViewHas('numeroHuespedes', 3);
        $respuesta->assertDontSeeText('Habitación 201');
    }

    public function test_la_busqueda_permite_habitaciones_de_mayor_capacidad(): void
    {
        $respuesta = $this->get(route('disponibilidad', [
            'entrada' => $this->entrada,
            'salida' => $this->salida,
            'huespedes' => 1,
        ]));

        $respuesta->assertOk();
        $respuesta->assertViewHas('numeroHuespedes', 1);
        $respuesta->assertSeeText('Habitación 201');

        $respuesta->assertViewHas('disponibles', function ($habitaciones) {
            return count($habitaciones) === 1
                && $habitaciones[0]->id === $this->habitacionId;
        });
    }

    public function test_la_busqueda_prioriza_habitaciones_de_capacidad_exacta(): void
    {
        $establecimientoId = DB::table('rooms')
            ->where('id', $this->habitacionId)
            ->value('establishment_id');

        $tipoTripleId = DB::table('room_types')->insertGetId([
            'establishment_id' => $establecimientoId,
            'name' => 'Triple',
            'capacity' => 3,
        ]);

        $habitacionTripleId = DB::table('rooms')->insertGetId([
            'establishment_id' => $establecimientoId,
            'room_type_id' => $tipoTripleId,
            'number' => '101',
            'operational_status' => 'active',
        ]);

        DB::table('room_rates')->insert([
            'room_type_id' => $tipoTripleId,
            'price_per_night' => '80.00',
            'valid_from' => $this->entrada,
            'valid_until' => $this->salida,
        ]);

        $respuesta = $this->get(route('disponibilidad', [
            'entrada' => $this->entrada,
            'salida' => $this->salida,
            'huespedes' => 2,
        ]));

        $respuesta->assertOk();

        $respuesta->assertViewHas('disponibles', function ($habitaciones) use ($habitacionTripleId) {
            return array_column($habitaciones, 'id') === [
                $this->habitacionId,
                $habitacionTripleId,
            ];
        });

        $respuesta->assertSeeTextInOrder([
            'Habitación 201',
            'Habitación 101',
        ]);
    }

    public function test_no_se_sugiere_reintentar_si_la_habitacion_tiene_capacidad_insuficiente(): void
    {
        $this->reservas->crear(
            $this->huespedId,
            $this->habitacionId,
            $this->entrada,
            $this->salida,
            2
        );

        $respuesta = $this->get(route('disponibilidad', [
            'entrada' => $this->entrada,
            'salida' => $this->salida,
            'huespedes' => 3,
        ]));

        $respuesta->assertOk();
        $respuesta->assertViewHas('disponibles', []);
        $respuesta->assertViewHas('reintentarDesde', null);
        $respuesta->assertDontSeeText(
            'Puedes volver a consultar la disponibilidad a partir de las'
        );
    }
}
