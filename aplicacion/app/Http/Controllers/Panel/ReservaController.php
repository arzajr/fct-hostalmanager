<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public function index(Request $request): View
    {
        $establecimientoId = $request->user()->establishment_id;

        $reservas = DB::table('reservations')
            ->join('rooms', 'rooms.id', '=', 'reservations.room_id')
            ->join('guests', 'reservations.guest_id', '=', 'guests.id')
            ->where('rooms.establishment_id', $establecimientoId)
            ->select(
                'reservations.*',
                'rooms.number as room_number',
                'guests.first_name',
                'guests.last_name',
                'guests.phone',
                'guests.email'
            )
            ->orderBy('reservations.check_in')
            ->orderBy('reservations.id')
            ->get();

        return view('panel.reservas.index', ['reservas' => $reservas]);
    }

    public function cancelar(Request $request, int $reservaId): RedirectResponse
    {
        $establecimientoId = $request->user()->establishment_id;

        $habitacionesDelEstablecimiento = DB::table('rooms')
            ->select('id')
            ->where('establishment_id', $establecimientoId);

        $actualizadas = DB::table('reservations')
            ->where('id', $reservaId)
            ->whereIn('room_id', $habitacionesDelEstablecimiento)
            ->whereIn('status', ['pending', 'confirmed'])
            ->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

        if ($actualizadas === 0) {
            return redirect()
                ->route('panel.reservas.index')
                ->with('aviso', 'No se ha podido cancelar la reserva.');
        }

        return redirect()
            ->route('panel.reservas.index')
            ->with('confirmacion', "Reserva {$reservaId} cancelada.");
    }
}
