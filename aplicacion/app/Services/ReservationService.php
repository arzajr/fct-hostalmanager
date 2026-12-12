<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReservationService
{
    public function __construct(
        private RoomAvailabilityService $disponibilidad,
        private ReservationPriceCalculator $calculador,
    ) {}

    public function crear(int $huespedId, int $habitacionId, string $entrada, string $salida): int
    {
        return DB::transaction(function () use ($huespedId, $habitacionId, $entrada, $salida) {
            $habitacion = DB::table('rooms')
                ->where('id', $habitacionId)
                ->lockForUpdate()
                ->first();

            if ($habitacion === null) {
                throw new RuntimeException('La habitación no existe.');
            }

            if (! $this->disponibilidad->estaDisponible($habitacionId, $entrada, $salida)) {
                throw new RuntimeException('La habitación no está disponible para esas fechas.');
            }

            $total = $this->calculador->calculate(
                $habitacion->room_type_id,
                new DateTimeImmutable($entrada),
                new DateTimeImmutable($salida)
            );

            $ahora = now();

            return DB::table('reservations')->insertGetId([
                'guest_id' => $huespedId,
                'room_id' => $habitacionId,
                'check_in' => $entrada,
                'check_out' => $salida,
                'status' => 'pending',
                'confirmation_expires_at' => $ahora->copy()->addMinutes(10),
                'confirmed_at' => null,
                'total_price' => $total,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        });
    }

    public function confirmar(int $reservaId): bool
    {
        $ahora = now();

        $filasActualizadas = DB::table('reservations')
            ->where('id', $reservaId)
            ->where('status', 'pending')
            ->where('confirmation_expires_at', '>', $ahora)
            ->update([
                'status' => 'confirmed',
                'confirmed_at' => $ahora,
                'updated_at' => $ahora,
            ]);

        return $filasActualizadas === 1;
    }

    public function cancelarPorRechazoDeCorreo(int $reservaId): bool
    {
        $filasActualizadas = DB::table('reservations')
            ->where('id', $reservaId)
            ->where('status', 'pending')
            ->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

        return $filasActualizadas === 1;
    }
}
