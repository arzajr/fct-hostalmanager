<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CancelacionReservaTest extends TestCase
{
    use RefreshDatabase;

    public function test_recepcion_no_puede_cancelar_una_reserva_de_otro_establecimiento(): void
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
        ]);

        $huespedId = DB::table('guests')->insertGetId([
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana@example.test',
            'phone' => '600000000',
        ]);

        $reservaHostalBId = DB::table('reservations')->insertGetId([
            'guest_id' => $huespedId,
            'room_id' => $habitacionHostalBId,
            'check_in' => '2026-12-17',
            'check_out' => '2026-12-19',
            'status' => 'confirmed',
            'total_price' => '120.00',
        ]);

        $respuesta = $this->actingAs($recepcionHostalA)
            ->patch(route('panel.reservas.cancelar', ['reservaId' => $reservaHostalBId]));

        $respuesta->assertRedirect(route('panel.reservas.index'));
        $respuesta->assertSessionHas('aviso', 'No se ha podido cancelar la reserva.');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaHostalBId,
            'status' => 'confirmed',
        ]);
    }
}
