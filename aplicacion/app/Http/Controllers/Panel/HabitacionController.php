<?php

namespace App\Http\Controllers\Panel;

use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HabitacionController extends Controller
{
    public function index(Request $request)
    {
        $establecimientoId = $request->user()->establishment_id;

        $habitaciones = DB::table('rooms')
            ->join('room_types', 'rooms.room_type_id', '=', 'room_types.id')
            ->where('rooms.establishment_id', $establecimientoId)
            ->orderBy('rooms.number')
            ->get([
                'rooms.id',
                'rooms.number',
                'room_types.name as room_type_name',
                'rooms.operational_status',
            ]);

        return view('panel.habitaciones.index', ['habitaciones' => $habitaciones]);
    }

    public function actualizarEstado(Request $request, int $habitacionId)
    {
        $datos = $request->validate([
            'operational_status' => ['required', 'in:active,maintenance'],
        ], [
            'operational_status.required' => 'Selecciona un estado para la habitación.',
            'operational_status.in' => 'El estado debe ser Activa o En mantenimiento.',
        ]);

        $habitacion = DB::table('rooms')
            ->where('id', $habitacionId)
            ->where('establishment_id', $request->user()->establishment_id)
            ->firstOrFail();

        DB::table('rooms')
            ->where('id', $habitacion->id)
            ->where('establishment_id', $request->user()->establishment_id)
            ->update([
                'operational_status' => $datos['operational_status'],
                'updated_at' => now(),
            ]);

        $respuesta = redirect()
            ->route('panel.habitaciones.index')
            ->with('confirmacion', "Estado actualizado para la habitación {$habitacion->number}.");

        if ($datos['operational_status'] === 'maintenance') {
            $ahora = now();

            $hayReservas = DB::table('reservations')
                ->where('room_id', $habitacion->id)
                ->where('check_out', '>', $ahora->toDateString())
                ->where(function ($query) use ($ahora) {
                    $query->where('status', 'confirmed')
                        ->orWhere(function ($pendiente) use ($ahora) {
                            $pendiente->where('status', 'pending')
                                ->where('confirmation_expires_at', '>', $ahora);
                        });
                })
                ->exists();
                
            if ($hayReservas) {
                $respuesta->with(
                    'aviso',
                    "La habitación {$habitacion->number} tiene reservas en curso o futuras. Revísalas en el panel de reservas."
                );
            }
        }

        return $respuesta;
    }
}
