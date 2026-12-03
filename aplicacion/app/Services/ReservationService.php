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

            return DB::table('reservations')->insertGetId([
                'guest_id' => $huespedId,
                'room_id' => $habitacionId,
                'check_in' => $entrada,
                'check_out' => $salida,
                'status' => 'confirmed',
                'total_price' => $total,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
