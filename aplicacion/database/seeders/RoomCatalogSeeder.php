<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RoomCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $establishmentId = DB::table('establishments')
            ->where('slug', 'hotel-restaurante-las-vegas')
            ->value('id');

        if (! $establishmentId) {
            throw new RuntimeException(
                'No se ha encontrado el Hotel Restaurante Las Vegas.'
            );
        }

        // Catálogo de habitaciones del establecimiento.
        $catalogo = [
            [
                'name' => 'Individual',
                'capacity' => 1,
                'description' => 'Habitación individual con una cama individual.',
                'rooms' => ['101', '102', '103'],
                'price_per_night' => 40,
            ],
            [
                'name' => 'Doble',
                'capacity' => 2,
                'description' => 'Alojamiento para dos personas con camas separadas',
                'rooms' => ['201', '202', '203', '204'],
                'price_per_night' => 60,
            ],
            [
                'name' => 'Triple',
                'capacity' => 3,
                'description' => 'Habitación triple con tres camas individuales.',
                'rooms' => ['301', '302'],
                'price_per_night' => 80,
            ],
        ];

        DB::transaction(function () use ($establishmentId, $catalogo) {
            foreach ($catalogo as $tipo) {

                // 1. Crear o actualizar el tipo de habitación.
                $criterioBusqueda = [
                    'establishment_id' => $establishmentId,
                    'name' => $tipo['name'],
                ];

                $datosTipoHabitacion = [
                    'capacity' => $tipo['capacity'],
                    'description' => $tipo['description'],
                ];

                DB::table('room_types')->updateOrInsert(
                    $criterioBusqueda,
                    $datosTipoHabitacion
                );

                // 2. Recuperar el identificador del tipo de habitación.
                $roomTypeId = DB::table('room_types')
                    ->where($criterioBusqueda)
                    ->value('id');

                // 3. Crear las habitaciones físicas que falten.
                foreach ($tipo['rooms'] as $numero) {
                    $habitacion = DB::table('rooms')
                        ->where('establishment_id', $establishmentId)
                        ->where('number', $numero)
                        ->first();

                    if ($habitacion) {
                        if ((int) $habitacion->room_type_id !== (int) $roomTypeId) {
                            throw new RuntimeException(
                                "La habitación {$numero} pertenece a otro tipo."
                            );
                        }

                        continue;
                    }

                    DB::table('rooms')->insert([
                        'establishment_id' => $establishmentId,
                        'room_type_id' => $roomTypeId,
                        'number' => $numero,
                        'operational_status' => 'active',
                    ]);
                }

                // 4. Registrar las tarifas de 2026 y 2027.
                foreach ([2026, 2027] as $anio) {
                    $inicio = "{$anio}-01-01";
                    $fin = "{$anio}-12-31";

                    $tarifas = DB::table('room_rates')
                        ->where('room_type_id', $roomTypeId)
                        ->where('valid_from', '<=', $fin)
                        ->where('valid_until', '>=', $inicio)
                        ->get();

                    if ($tarifas->isNotEmpty()) {
                        $tarifa = $tarifas->first();

                        if (
                            $tarifas->count() === 1
                            && $tarifa->valid_from === $inicio
                            && $tarifa->valid_until === $fin
                            && (float) $tarifa->price_per_night === (float) $tipo['price_per_night']
                        ) {
                            continue;
                        }

                        throw new RuntimeException(
                            "Existe una tarifa incompatible para {$tipo['name']} en {$anio}."
                        );
                    }

                    DB::table('room_rates')->insert([
                        'room_type_id' => $roomTypeId,
                        'valid_from' => $inicio,
                        'valid_until' => $fin,
                        'price_per_night' => $tipo['price_per_night'],
                    ]);
                }
            }
        });
    }
}
