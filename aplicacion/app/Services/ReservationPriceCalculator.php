<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReservationPriceCalculator
{
    public function calculate(
        int $roomTypeId,
        DateTimeImmutable $entrada,
        DateTimeImmutable $salida
    ) {

        if ($salida <= $entrada) {
            throw new \InvalidArgumentException('La fecha de salida debe ser posterior a la de entrada.');
        }

        $total = 0;

        for ($noche = $entrada; $noche < $salida; $noche = $noche->modify('+1 day')) {
            $fecha = $noche->format('Y-m-d');

            $precios = DB::table('room_rates')
                ->where('room_type_id', $roomTypeId)
                ->where('valid_from', '<=', $fecha)
                ->where('valid_until', '>=', $fecha)
                ->pluck('price_per_night')
                ->all();

            if (count($precios) === 0) {
                throw new RuntimeException("Falta la tarifa para la noche del {$fecha}.");
            }

            if (count($precios) > 1) {
                throw new RuntimeException("Hay varias tarifas para la noche del {$fecha}.");
            }

            $total += $precios[0];
        }

        return $total;
    }
}
