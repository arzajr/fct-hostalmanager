<?php

namespace App\Http\Controllers;

use App\Services\RoomAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisponibilidadController extends Controller
{
    public function index(Request $request, RoomAvailabilityService $disponibilidad)
    {
        if ($request->hasAny(['entrada', 'salida'])) {
            $fechas = $request->validate([
                'entrada' => ['required', 'date_format:Y-m-d'],
                'salida'  => ['required', 'date_format:Y-m-d', 'after:entrada'],
            ], [
                'entrada.required'    => 'Indica la fecha de entrada.',
                'salida.required'     => 'Indica la fecha de salida.',
                'entrada.date_format' => 'La fecha de entrada debe tener el formato AAAA-MM-DD.',
                'salida.date_format'  => 'La fecha de salida debe tener el formato AAAA-MM-DD.',
                'salida.after'        => 'La salida debe ser posterior a la entrada.',
            ]);

            $entrada = $fechas['entrada'];
            $salida = $fechas['salida'];

            $habitaciones = DB::table('rooms')
                ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
                ->where('establishments.slug', 'hotel-restaurante-las-vegas')
                ->orderBy('rooms.number')
                ->get(['rooms.id', 'rooms.number']);

            $disponibles = [];

            foreach ($habitaciones as $habitacion) {
                if ($disponibilidad->estaDisponible($habitacion->id, $entrada, $salida)) {
                    $disponibles[] = $habitacion->number;
                }
            }

            return view('disponibilidad', ['disponibles' => $disponibles]);
        }

        return view('disponibilidad');
    }
}