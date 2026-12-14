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
            'guest_count' => 1,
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

    public function test_recepcion_no_puede_cancelar_una_solicitud_que_caduca_con_el_panel_abierto(): void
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

        $reservaId = DB::table('reservations')->insertGetId([
            'guest_id' => $huespedId,
            'guest_count' => 1,
            'room_id' => $habitacion->id,
            'check_in' => '2026-12-17',
            'check_out' => '2026-12-19',
            'status' => 'pending',
            'confirmation_expires_at' => '2026-12-11 18:10:00',
            'total_price' => '120.00',
        ]);

        $urlPanel = route('panel.reservas.index');
        $urlCancelar = route('panel.reservas.cancelar', ['reservaId' => $reservaId]);

        // A las 18:09 recepción abre el panel y puede cancelar la solicitud.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 18:09:00'));

        $panel = $this->actingAs($recepcion)->get($urlPanel);

        $panel->assertOk();
        $panel->assertSeeText('Pendiente');
        $panel->assertSee($urlCancelar);

        // A las 18:11 pulsa el botón que seguía visible en la pestaña.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-11 18:11:00'));

        $respuesta = $this->patch($urlCancelar);

        $respuesta->assertRedirect($urlPanel);
        $respuesta->assertSessionHas('aviso', 'No se ha podido cancelar la reserva.');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservaId,
            'status' => 'pending',
        ]);

        // Al cargar de nuevo el panel, recepción ve el estado actualizado.
        $panelActualizado = $this->get($urlPanel);

        $panelActualizado->assertOk();
        $panelActualizado->assertSeeText('Caducada');
        $panelActualizado->assertDontSee($urlCancelar);
    }
}
