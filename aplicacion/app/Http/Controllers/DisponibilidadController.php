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
        if ($request->hasAny(['entrada', 'salida', 'huespedes'])) {
            $datos = $request->validate([
                'entrada' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'salida' => ['required', 'date_format:Y-m-d', 'after:entrada'],
                'huespedes' => ['required', 'integer', 'min:1'],
            ], [
                'entrada.after_or_equal' => 'La fecha de entrada debe ser hoy o posterior.',
                'entrada.required' => 'Indica la fecha de entrada.',
                'salida.required' => 'Indica la fecha de salida.',
                'entrada.date_format' => 'La fecha de entrada debe tener el formato AAAA-MM-DD.',
                'salida.date_format' => 'La fecha de salida debe tener el formato AAAA-MM-DD.',
                'salida.after' => 'La salida debe ser posterior a la entrada.',
                'huespedes.required' => 'Indica el número de huéspedes.',
                'huespedes.integer' => 'El número de huéspedes debe ser un número entero.',
                'huespedes.min' => 'Debe alojarse al menos un huésped.',
            ]);

            $entrada = $datos['entrada'];
            $salida = $datos['salida'];
            $numeroHuespedes = (int) $datos['huespedes'];

            $habitaciones = DB::table('rooms')
                ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
                ->join('room_types', function ($join) {
                    $join->on('rooms.room_type_id', '=', 'room_types.id')
                        ->on('rooms.establishment_id', '=', 'room_types.establishment_id');
                })
                ->where('establishments.slug', 'hotel-restaurante-las-vegas')
                ->where('rooms.operational_status', 'active')
                ->where('room_types.capacity', '>=', $numeroHuespedes)
                ->orderBy('room_types.capacity')
                ->orderBy('rooms.number')
                ->get([
                    'rooms.id',
                    'rooms.number',
                    'rooms.room_type_id',
                    'rooms.description as descripcion_individual',
                    'room_types.name as tipo',
                    'room_types.capacity',
                    'room_types.description as descripcion_general',
                ]);

            $disponibles = [];
            $reintentarDesde = null;
            $primeraNoche = new DateTimeImmutable($entrada);
            $fechaSalida = new DateTimeImmutable($salida);

            $numeroNoches = $primeraNoche->diff($fechaSalida)->days;

            foreach ($habitaciones as $habitacion) {
                $libre = $disponibilidad->estaDisponible($habitacion->id, $entrada, $salida);
                $posibleLiberacion = null;

                if (! $libre) {
                    $posibleLiberacion = $disponibilidad->posibleLiberacionPorCaducidad(
                        $habitacion->id,
                        $entrada,
                        $salida
                    );

                    if ($posibleLiberacion === null) {
                        continue;
                    }
                }

                try {
                    $precioTotal = $calculador->calculate(
                        $habitacion->room_type_id,
                        $primeraNoche,
                        $fechaSalida
                    );
                } catch (DomainException $error) {
                    continue;
                }

                if ($libre) {
                    $habitacion->precio_total = $precioTotal;
                    $disponibles[] = $habitacion;
                } elseif ($reintentarDesde === null || $posibleLiberacion < $reintentarDesde) {
                    $reintentarDesde = $posibleLiberacion;
                }
            }

            $habitacionesIds = collect($disponibles)->pluck('id');

            $imagenes = DB::table('room_images')
                ->whereIn('room_id', $habitacionesIds)
                ->orderBy('position')
                ->get([
                    'room_id',
                    'path',
                    'alt_text',
                    'position',
                ])
                ->groupBy('room_id');

            $servicios = DB::table('amenity_room')
                ->join('amenities', 'amenity_room.amenity_id', '=', 'amenities.id')
                ->whereIn('amenity_room.room_id', $habitacionesIds)
                ->orderBy('amenities.name')
                ->get([
                    'amenity_room.room_id',
                    'amenities.name',
                ])
                ->groupBy('room_id');

            $serviciosDestacados = [
                'Balcón',
                'Vistas a la montaña',
                'Aire acondicionado',
                'Escritorio',
                'Secador de pelo',
            ];

            foreach ($disponibles as $habitacion) {
                $habitacion->imagenes = $imagenes->get($habitacion->id, collect());

                $habitacion->servicios = $servicios
                    ->get($habitacion->id, collect())
                    ->map(function ($servicio) use ($serviciosDestacados) {
                        $servicio->destacado = in_array(
                            $servicio->name,
                            $serviciosDestacados,
                            true
                        );

                        return $servicio;
                    })
                    ->sortByDesc('destacado')
                    ->values();
            }

            return view('disponibilidad', [
                'disponibles' => $disponibles,
                'numeroHuespedes' => $numeroHuespedes,
                'numeroNoches' => $numeroNoches,
                'reintentarDesde' => $disponibles === [] ? $reintentarDesde : null,
            ]);
        }

        return view('disponibilidad');
    }
}
