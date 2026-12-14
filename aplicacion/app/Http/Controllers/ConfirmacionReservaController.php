<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;

class ConfirmacionReservaController extends Controller
{
    public function show(int $reservaId): View
    {
        $reserva = DB::table('reservations')
            ->join('rooms', 'reservations.room_id', '=', 'rooms.id')
            ->where('reservations.id', $reservaId)
            ->select(
                'reservations.id',
                'rooms.number as numero_habitacion',
                'reservations.check_in',
                'reservations.check_out',
                'reservations.guest_count',
                'reservations.total_price',
                'reservations.status',
                'reservations.confirmation_expires_at'
            )
            ->firstOrFail();

        $puedeConfirmar = $reserva->status === 'pending'
            && $reserva->confirmation_expires_at !== null
            && Carbon::parse($reserva->confirmation_expires_at)->isAfter(now());

        return view('reservas.confirmacion', [
            'reserva' => $reserva,
            'puedeConfirmar' => $puedeConfirmar,
        ]);
    }

    public function confirmar(int $reservaId, ReservationService $reservas): RedirectResponse
    {
        if ($reservas->confirmar($reservaId)) {
            return redirect()
                ->route('disponibilidad')
                ->with('confirmacion', "Reserva confirmada. Número de reserva: {$reservaId}.");
        }

        return redirect()
            ->route('disponibilidad')
            ->with('aviso', 'Esta solicitud ya no está pendiente de confirmación o su plazo ha finalizado.');
    }
}
