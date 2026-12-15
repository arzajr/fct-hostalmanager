<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RoomDetailsSeeder extends Seeder
{
    public function run(): void
    {
        $hotelId = DB::table('establishments')
            ->where('slug', 'hotel-restaurante-las-vegas')
            ->value('id');

        if ($hotelId === null) {
            throw new RuntimeException('Ejecuta primero EstablishmentSeeder.');
        }

        $habitaciones = DB::table('rooms')
            ->where('establishment_id', $hotelId)
            ->pluck('id', 'number');

        $catalogo = $this->catalogo();

        // Comprobar todos los recursos antes de modificar el catálogo.
        foreach ($catalogo as $numero => $datos) {
            if (! $habitaciones->has($numero)) {
                throw new RuntimeException("Falta la habitación {$numero}. Ejecuta RoomCatalogSeeder.");
            }

            foreach ($datos['fotos'] as $posicion => $texto) {
                $ruta = $this->rutaImagen($numero, $posicion);

                if (! is_file(public_path($ruta))) {
                    throw new RuntimeException("No se encontró public/{$ruta}");
                }
            }
        }

        DB::transaction(function () use ($catalogo, $habitaciones) {
            $comunes = [
                'WiFi gratuito',
                'Baño privado',
                'Televisión',
                'Calefacción',
                'Ropa de cama',
                'Toallas',
                'Armario',
            ];

            $nombres = collect($catalogo)->pluck('servicios')->flatten()
                ->merge($comunes)->unique();

            $ahora = now();

            foreach ($nombres as $nombre) {
                if (! DB::table('amenities')->where('name', $nombre)->exists()) {
                    DB::table('amenities')->insert([
                        'name' => $nombre,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
            }

            $servicios = DB::table('amenities')->whereIn('name', $nombres)->pluck('id', 'name');

            foreach ($catalogo as $numero => $datos) {
                $roomId = $habitaciones->get($numero);

                DB::table('rooms')->where('id', $roomId)
                    ->whereNull('description')
                    ->update(['description' => $datos['descripcion']]);

                foreach (array_merge($comunes, $datos['servicios']) as $nombre) {
                    $asignacion = [
                        'amenity_id' => $servicios->get($nombre),
                        'room_id' => $roomId,
                    ];

                    if (! DB::table('amenity_room')->where($asignacion)->exists()) {
                        DB::table('amenity_room')->insert($asignacion);
                    }
                }

                foreach ($datos['fotos'] as $posicion => $texto) {
                    $ruta = $this->rutaImagen($numero, $posicion);
                    $clave = ['room_id' => $roomId, 'position' => $posicion];
                    $imagen = DB::table('room_images')->where($clave)->first();

                    if ($imagen && $imagen->path !== $ruta) {
                        throw new RuntimeException("La habitación {$numero} ya tiene otra foto en la posición {$posicion}.");
                    }

                    if (! $imagen) {
                        DB::table('room_images')->insert($clave + [
                            'path' => $ruta,
                            'alt_text' => $texto,
                            'created_at' => $ahora,
                            'updated_at' => $ahora,
                        ]);
                    }
                }
            }
        });
    }

    private function rutaImagen(int $numero, int $posicion): string
    {
        return sprintf('images/rooms/%d/%02d.webp', $numero, $posicion);
    }

    private function catalogo(): array
    {
        return [
            101 => [
                'descripcion' => 'El escritorio queda junto a la ventana que da al jardín de hortensias.',
                'servicios' => ['Escritorio'],
                'fotos' => [
                    1 => 'Dormitorio individual con escritorio y ventana abierta al jardín.',
                    2 => 'Cama individual con manta terracota y mesilla a la derecha.',
                    3 => 'Baño con ducha a la izquierda y lavabo bajo un espejo de madera.',
                ],
            ],
            102 => [
                'descripcion' => 'La ventana da a los tejados del pueblo. La habitación cuenta con una zona de trabajo.',
                'servicios' => ['Escritorio', 'Secador de pelo'],
                'fotos' => [
                    1 => 'Habitación individual con ventana y ropa de cama en tonos azules.',
                    2 => 'Vista frontal de la cama con cabecero de madera y cojín azul grisáceo.',
                    3 => 'Baño privado con ducha y lavabo frente al espejo.',
                ],
            ],
            103 => [
                'descripcion' => 'Desde la ventana de madera se ven las colinas del valle. El techo conserva una viga vista.',
                'servicios' => ['Escritorio', 'Vistas a la montaña'],
                'fotos' => [
                    1 => 'Dormitorio con una cama, escritorio y ventana abierta a las colinas.',
                    2 => 'Cama con manta mostaza bajo una lámina de flores silvestres.',
                    3 => 'Baño con mampara de cristal y espejo redondo sobre el lavabo.',
                ],
            ],
            201 => [
                'descripcion' => 'La puerta acristalada se abre al balcón con vistas al valle. Junto a ella hay un escritorio.',
                'servicios' => ['Balcón', 'Vistas a la montaña', 'Escritorio', 'Secador de pelo'],
                'fotos' => [
                    1 => 'Dos camas individuales junto al balcón con vistas al valle.',
                    2 => 'Dos camas con mantas verde salvia separadas por una mesilla.',
                    3 => 'Baño con mueble de madera y ducha con mampara de cristal.',
                ],
            ],
            202 => [
                'descripcion' => 'La ventana da a un patio de piedra con hortensias. Hay una mesa de trabajo junto a la ventana.',
                'servicios' => ['Escritorio'],
                'fotos' => [
                    1 => 'Dormitorio doble con escritorio y ventana hacia un patio de piedra.',
                    2 => 'Dos camas separadas con cojines azules y cuadros de la costa.',
                    3 => 'Baño con ducha y cenefa azul en la pared del lavabo.',
                ],
            ],
            203 => [
                'descripcion' => 'El balcón permite disfrutar de las vistas a la montaña desde la habitación.',
                'servicios' => ['Balcón', 'Vistas a la montaña', 'Secador de pelo'],
                'fotos' => [
                    1 => 'Habitación con dos camas y salida al balcón.',
                    2 => 'Vista frontal de las camas con textiles en tonos teja.',
                    3 => 'Baño privado con ducha y revestimiento en tonos piedra.',
                ],
            ],
            204 => [
                'descripcion' => 'Habitación orientada a la calle, con aire acondicionado y muebles de madera clara.',
                'servicios' => ['Aire acondicionado', 'Escritorio'],
                'fotos' => [
                    1 => 'Dormitorio con dos camas individuales y ventana al exterior.',
                    2 => 'Cabeceros de madera y mantas en tonos neutros sobre las dos camas.',
                    3 => 'Baño privado con lavabo y zona de ducha.',
                ],
            ],
            301 => [
                'descripcion' => 'La ventana da al jardín. Las tres camas están alineadas y separadas por mesillas.',
                'servicios' => ['Escritorio', 'Secador de pelo'],
                'fotos' => [
                    1 => 'Tres camas individuales y escritorio frente a la ventana del jardín.',
                    2 => 'Tres camas con cojines verdes y dos mesillas con lámparas.',
                    3 => 'Baño con ducha a la izquierda y lavabo sobre una balda de madera.',
                ],
            ],
            302 => [
                'descripcion' => 'Habitación con vigas de madera y vistas a las colinas desde la ventana.',
                'servicios' => ['Vistas a la montaña', 'Aire acondicionado', 'Secador de pelo'],
                'fotos' => [
                    1 => 'Dormitorio triple con ventana hacia las colinas.',
                    2 => 'Vista frontal de las tres camas con mantas azules.',
                    3 => 'Zona de lavabo y ducha del baño privado de la habitación triple.',
                ],
            ],
        ];
    }
}
