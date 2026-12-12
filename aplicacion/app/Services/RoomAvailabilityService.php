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
            ->where(function ($query) {
                $query->where('status', 'confirmed')
                    ->orWhere(function ($query) {
                        $query->where('status', 'pending')
                            ->where('confirmation_expires_at', '>', now());
                    });
            })
            ->where('check_out', '>', $entradaNueva)
            ->where('check_in', '<', $salidaNueva)
            ->exists();
    }

    public function posibleLiberacionPorCaducidad(
        int $habitacionId,
        string $entrada,
        string $salida
    ): ?string {
        $reservasSolapadas = DB::table('reservations')
            ->where('room_id', $habitacionId)
            ->where('check_out', '>', $entrada)
            ->where('check_in', '<', $salida);

        $hayConfirmada = (clone $reservasSolapadas)
            ->where('status', 'confirmed')
            ->exists();

        if ($hayConfirmada) {
            return null;
        }

        return $reservasSolapadas
            ->where('status', 'pending')
            ->where('confirmation_expires_at', '>', now())
            ->max('confirmation_expires_at');
    }


    public function estaDisponible(int $habitacionId, string $entradaNueva, string $salidaNueva): bool
    {
        if ($this->haySolapamiento($habitacionId, $entradaNueva, $salidaNueva)) {
            return false;
        }

        return DB::table('rooms')
            ->where('id', $habitacionId)
            ->where('operational_status', 'active')
            ->exists();
    }
}
