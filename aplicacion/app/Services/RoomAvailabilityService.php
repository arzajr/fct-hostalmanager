<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RoomAvailabilityService
{
    /**
     * Las fechas deben llegar validadas en formato Y-m-d.
     */
    public function haySolapamiento(int $habitacionId, string $entradaNueva, string $salidaNueva): bool
    {
        if ($salidaNueva <= $entradaNueva) {
            throw new InvalidArgumentException('La salida debe ser posterior a la entrada.');
        }

        return DB::table('reservations')
            ->where('room_id', $habitacionId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('check_out', '>', $entradaNueva)
            ->where('check_in', '<', $salidaNueva)
            ->exists();
    }
}
