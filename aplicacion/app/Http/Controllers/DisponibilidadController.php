<?php

namespace App\Http\Controllers;

use App\Services\ReservationPriceCalculator;
use App\Services\RoomAvailabilityService;
use DateTimeImmutable;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisponibilidadController extends Controller
{
    public function index(Request $request, RoomAvailabilityService $disponibilidad, ReservationPriceCalculator $calculador)
    {
        if ($request->hasAny(['entrada', 'salida'])) {
            $fechas = $request->validate([
                'entrada' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'salida' => ['required', 'date_format:Y-m-d', 'after:entrada'],
            ], [
                'entrada.after_or_equal' => 'La fecha de entrada debe ser hoy o posterior.',
                'entrada.required' => 'Indica la fecha de entrada.',
                'salida.required' => 'Indica la fecha de salida.',
                'entrada.date_format' => 'La fecha de entrada debe tener el formato AAAA-MM-DD.',
                'salida.date_format' => 'La fecha de salida debe tener el formato AAAA-MM-DD.',
                'salida.after' => 'La salida debe ser posterior a la entrada.',
            ]);

            $entrada = $fechas['entrada'];
            $salida = $fechas['salida'];

            $habitaciones = DB::table('rooms')
                ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
                ->where('establishments.slug', 'hotel-restaurante-las-vegas')
                ->orderBy('rooms.number')
                ->get(['rooms.id', 'rooms.number', 'rooms.room_type_id']);

            $disponibles = [];
            $primeraNoche = new DateTimeImmutable($entrada);
            $fechaSalida = new DateTimeImmutable($salida);

            foreach ($habitaciones as $habitacion) {
                if (! $disponibilidad->estaDisponible($habitacion->id, $entrada, $salida)) {
                    continue;
                }

                try {
                    $calculador->calculate($habitacion->room_type_id, $primeraNoche, $fechaSalida);
                } catch (DomainException $error) {
                    continue;
                }

                $disponibles[] = $habitacion;
            }

            return view('disponibilidad', ['disponibles' => $disponibles]);
        }

        return view('disponibilidad');
    }
}
