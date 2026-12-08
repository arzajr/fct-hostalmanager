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
}
