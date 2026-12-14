<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CambioEstadoHabitacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_recepcion_no_puede_cambiar_el_estado_de_una_habitacion_de_otro_establecimiento(): void
    {
        $hostalAId = DB::table('establishments')->insertGetId([
            'name' => 'Hostal A',
            'slug' => 'hostal-a',
            'phone' => '600000001',
            'address' => 'Calle de prueba 1',
            'city' => 'Ribas de Sil',
            'postal_code' => '27310',
        ]);

        $hostalBId = DB::table('establishments')->insertGetId([
            'name' => 'Hostal B',
            'slug' => 'hostal-b',
            'phone' => '600000002',
            'address' => 'Calle de prueba 2',
            'city' => 'Ribas de Sil',
            'postal_code' => '27310',
        ]);

        $recepcionHostalA = User::factory()->create([
            'establishment_id' => $hostalAId,
            'role' => 'staff',
        ]);

        $tipoHostalBId = DB::table('room_types')->insertGetId([
            'establishment_id' => $hostalBId,
            'name' => 'Doble',
            'capacity' => 2,
        ]);

        $habitacionHostalBId = DB::table('rooms')->insertGetId([
            'establishment_id' => $hostalBId,
            'room_type_id' => $tipoHostalBId,
            'number' => '201',
            'operational_status' => 'active',
        ]);

        $respuesta = $this->actingAs($recepcionHostalA)
            ->patch(
                route('panel.habitaciones.actualizarEstado', [
                    'habitacionId' => $habitacionHostalBId,
                ]),
                ['operational_status' => 'maintenance']
            );

        $respuesta->assertNotFound();

        $this->assertDatabaseHas('rooms', [
            'id' => $habitacionHostalBId,
            'establishment_id' => $hostalBId,
            'operational_status' => 'active',
        ]);
    }

    public function test_el_aviso_de_mantenimiento_desaparece_al_caducar_la_reserva_pendiente(): void
    {
        $this->seed();

        $habitacion = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.number', '201')
            ->select('rooms.id', 'rooms.establishment_id')
            ->firstOrFail();

        $recepcion = User::factory()->create([
            'establishment_id' => $habitacion->establishment_id,
            'role' => 'staff',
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
            'room_id' => $habitacion->id,
            'check_in' => '2026-12-17',
            'check_out' => '2026-12-19',
            'status' => 'pending',
            'confirmation_expires_at' => '2026-12-11 18:10:00',
            'total_price' => '120.00',
        ]);

        $url = route('panel.habitaciones.actualizarEstado', [
            'habitacionId' => $habitacion->id,
        ]);

        $this->actingAs($recepcion);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 18:09:59'));

        $antesDeCaducar = $this->patch($url, ['operational_status' => 'maintenance']);

        $antesDeCaducar->assertRedirect(route('panel.habitaciones.index'));
        $antesDeCaducar->assertSessionHas(
            'aviso',
            'La habitación 201 tiene reservas en curso o futuras. Revísalas en el panel de reservas.'
        );

        // Volvemos a activar la habitación para repetir el cambio al vencer el plazo.
        $this->patch($url, ['operational_status' => 'active']);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 18:10:00'));

        $alCaducar = $this->patch($url, ['operational_status' => 'maintenance']);

        $alCaducar->assertRedirect(route('panel.habitaciones.index'));
        $alCaducar->assertSessionHas('confirmacion');
        $alCaducar->assertSessionMissing('aviso');

        $this->assertDatabaseHas('rooms', [
            'id' => $habitacion->id,
            'operational_status' => 'maintenance',
        ]);
    }
}
