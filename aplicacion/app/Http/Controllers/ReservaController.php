<?php

namespace App\Http\Controllers;

use App\Services\ReservationPriceCalculator;
use App\Services\ReservationService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservaController extends Controller
{
    public function create(Request $request, int $habitacionId, ReservationPriceCalculator $calculador)
    {
        $fechas = $request->validate([
            'entrada' => ['required', 'date_format:Y-m-d'],
            'salida' => ['required', 'date_format:Y-m-d', 'after:entrada'],
        ]);

        $habitacion = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.id', $habitacionId)
            ->select('rooms.id', 'rooms.number', 'rooms.room_type_id')
            ->firstOrFail();

        try {
            $total = $calculador->calculate(
                $habitacion->room_type_id,
                new DateTimeImmutable($fechas['entrada']),
                new DateTimeImmutable($fechas['salida'])
            );
        } catch (\DomainException $error) {
            return redirect()
                ->route('disponibilidad', $fechas)
                ->with('aviso', 'No se puede calcular el precio de esta habitación para las fechas seleccionadas.');
        }

        return view('reservas.create', [
            'habitacion' => $habitacion,
            'fechas' => $fechas,
            'total' => $total,
        ]);
    }

    public function store(Request $request, int $habitacionId, ReservationService $reservas)
    {
        $datos = $request->validate([
            'entrada' => ['required', 'date_format:Y-m-d'],
            'salida' => ['required', 'date_format:Y-m-d', 'after:entrada'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $habitacion = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.id', $habitacionId)
            ->select('rooms.id')
            ->firstOrFail();

        try {
            $reservaId = DB::transaction(function () use ($datos, $habitacion, $reservas) {
                $ahora = now();

                $huespedId = DB::table('guests')->insertGetId([
                    'first_name' => $datos['first_name'],
                    'last_name' => $datos['last_name'],
                    'email' => $datos['email'],
                    'phone' => $datos['phone'],
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);

                return $reservas->crear(
                    $huespedId,
                    $habitacion->id,
                    $datos['entrada'],
                    $datos['salida']
                );
            });
        } catch (\DomainException $error) {
            return redirect()
                ->route('disponibilidad', [
                    'entrada' => $datos['entrada'],
                    'salida' => $datos['salida'],
                ])
                ->with('aviso', 'No se puede calcular el precio de esta habitación para las fechas seleccionadas.');
        } catch (\RuntimeException $error) {
            if ($error->getMessage() !== 'La habitación no está disponible para esas fechas.') {
                throw $error;
            }

            return redirect()
                ->route('disponibilidad', [
                    'entrada' => $datos['entrada'],
                    'salida' => $datos['salida'],
                ])
                ->with('aviso', 'La habitación ya no está disponible para esas fechas.');
        }

        return redirect()
            ->route('disponibilidad')
            ->with('confirmacion', "Reserva confirmada. Número de reserva: {$reservaId}.");
    }
}
