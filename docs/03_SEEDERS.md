# Datos de prueba de HostalManager

## 1. Catálogo de demostración

Los seeders de `aplicacion/database/seeders/` preparan el Hotel Restaurante Las Vegas para probar la búsqueda de disponibilidad, la reserva de habitaciones y el panel de recepción. El catálogo inicial reúne **9 habitaciones y 17 plazas**.

| Tipo | Plazas por habitación | Números de habitación | Plazas totales | Precio por habitación y noche |
|---|---:|---|---:|---:|
| Individual | 1 | 101, 102, 103 | 3 | 40 € |
| Doble | 2 | 201, 202, 203, 204 | 8 | 60 € |
| Triple | 3 | 301, 302 | 6 | 80 € |

Cada tipo tiene dos tarifas anuales, una del 1 de enero al 31 de diciembre de 2026 y otra del 1 de enero al 31 de diciembre de 2027. Ambos periodos incluyen sus fechas de inicio y fin. Las habitaciones de un mismo tipo comparten las tarifas a través de `room_rates.room_type_id`.

Por ejemplo, una estancia en la habitación `201` con entrada el 31 de diciembre de 2026 y salida el 2 de enero de 2027 cuesta **120 €**. La primera noche se calcula con la tarifa de 2026 y la segunda con la de 2027. El día de salida no se cobra.

### Descripciones, fotografías y servicios

Cada habitación tiene una descripción individual y tres fotografías WebP. Las imágenes se generaron con inteligencia artificial para la demostración de la FCT. Las vistas, el mobiliario y los servicios asignados son ficticios.

Los archivos se guardan en `aplicacion/public/images/rooms/`, en una carpeta por número de habitación. La tabla `room_images` guarda la ruta relativa al directorio `public/`, el texto alternativo y la posición. La habitación `201` sirve de ejemplo.

| Posición | Ruta en `room_images.path` | Contenido |
|---:|---|---|
| 1 | `images/rooms/201/01.webp` | Vista general con las dos camas y el balcón. Es la portada. |
| 2 | `images/rooms/201/02.webp` | Vista frontal de las camas y la mesilla central. |
| 3 | `images/rooms/201/03.webp` | Baño privado con ducha. |

Las nueve habitaciones comparten siete servicios básicos. Todas disponen de WiFi gratuito, baño privado, televisión, calefacción, ropa de cama, toallas y armario. La tabla recoge los servicios adicionales de cada una.

| Habitación | Servicios adicionales | Total |
|---|---|---:|
| 101 | Escritorio | 8 |
| 102 | Escritorio y secador de pelo | 9 |
| 103 | Escritorio y vistas a la montaña | 9 |
| 201 | Balcón, vistas a la montaña, escritorio y secador de pelo | 11 |
| 202 | Escritorio | 8 |
| 203 | Balcón, vistas a la montaña y secador de pelo | 10 |
| 204 | Aire acondicionado y escritorio | 9 |
| 301 | Escritorio y secador de pelo | 9 |
| 302 | Vistas a la montaña, aire acondicionado y secador de pelo | 10 |

En total, los **12 servicios distintos** de `amenities` generan **83 asignaciones** en `amenity_room`, 63 comunes y 20 adicionales. La estructura de estas relaciones se explica en [Base de datos](02_BASE_DE_DATOS.md).

## 2. Orden de ejecución y relaciones

`DatabaseSeeder` ejecuta los seeders en el siguiente orden.

| Orden | Seeder | Función |
|---|---|---|
| 1 | `EstablishmentSeeder` | Crea o actualiza el establecimiento, sus datos de contacto y su dirección. |
| 2 | `RoomCatalogSeeder` | Carga los tipos de habitación, las habitaciones físicas y las tarifas del hotel. |
| 3 | `RoomDetailsSeeder` | Completa las descripciones individuales, registra las fotografías y asigna los servicios a cada habitación. |
| 4 | `StaffUserSeeder` | Prepara la cuenta de recepción solo cuando el entorno es `local`. |

Los tres últimos seeders buscan el establecimiento por el `slug` `hotel-restaurante-las-vegas`. Si no lo encuentran, interrumpen la ejecución con una excepción.

Para cada tipo de habitación, `RoomCatalogSeeder` recupera el identificador de `room_types` y lo guarda en `rooms.room_type_id` y `room_rates.room_type_id`. El número de habitación se almacena como texto y se busca dentro del establecimiento. Así, dos hoteles pueden tener una habitación `201` sin compartir el mismo registro.

Antes de escribir en la base de datos, `RoomDetailsSeeder` busca las nueve habitaciones por su número dentro del hotel y comprueba que existen los 27 archivos mediante `is_file(public_path($ruta))`. Si falta una habitación o un archivo, la excepción identifica el número o la ruta que debe revisarse. El seeder utiliza los identificadores de las habitaciones recuperadas para vincular las imágenes y los servicios.

## 3. Qué ocurre al repetir la carga

| Tabla o campo | Criterio de búsqueda | Comportamiento |
|---|---|---|
| `establishments` | `slug` | Crea el hotel o actualiza sus datos. |
| `room_types` | `establishment_id` y `name` | Utiliza `updateOrInsert()` para crear el tipo o actualizar su capacidad y descripción. |
| `rooms` | `establishment_id` y `number` | Crea las habitaciones que faltan con estado `active`. Si la habitación ya pertenece al tipo previsto, conserva su estado, incluido `maintenance`. Si pertenece a otro tipo, detiene la carga del catálogo. |
| `room_rates` | Tipo de habitación y periodos que se solapan con el año de carga | Inserta la tarifa si el año está libre. Si hay una sola tarifa con las mismas fechas y el mismo precio, la conserva. Cualquier otra coincidencia detiene la carga del catálogo. |
| `rooms.description` | Identificador de la habitación del hotel | Completa la descripción solo si su valor es `NULL`. Conserva cualquier texto existente, incluida una cadena vacía. |
| `amenities` | `name` | Crea los servicios que faltan y reutiliza los existentes. |
| `amenity_room` | `amenity_id` y `room_id` | Añade las asociaciones que faltan y conserva las anteriores. |
| `room_images` | `room_id` y `position` | Inserta la imagen si la posición está libre. Si coincide la ruta, conserva el registro y su texto alternativo. Si la ruta es distinta, interrumpe la carga de detalles. |
| `users` | `email` | Busca la cuenta con `firstOrNew()`. Si ya existe, actualiza el nombre, el rol y el establecimiento, y conserva la contraseña. |

Por ejemplo, si la tarifa de la habitación doble para 2026 ya es de 60 € y se cambia el precio del seeder a 65 €, la siguiente ejecución detectará el conflicto y conservará la tarifa existente.

Cada seeder del catálogo utiliza su propia transacción. `RoomCatalogSeeder` agrupa los cambios de tipos, habitaciones y tarifas. `RoomDetailsSeeder` agrupa las descripciones individuales, los servicios, las asignaciones y las fotografías. Si una posición de imagen está ocupada por otra ruta, se revierten los cambios de esa ejecución de `RoomDetailsSeeder`. El establecimiento y el catálogo ya cargados se conservan.

Repetir la carga permite completar datos que faltan. Para cambiar una descripción individual ya guardada, corregir un texto alternativo o retirar un servicio asignado, hay que modificar el registro correspondiente. Ninguno de los dos seeders modifica huéspedes ni reservas.

## 4. Ejecución con Laravel Sail

Antes de ejecutar la carga completa, comprueba que los contenedores están en marcha, las migraciones están aplicadas y las nueve carpetas con sus archivos WebP están en `aplicacion/public/images/rooms/`. Ejecuta los comandos desde `aplicacion/`.

```bash
./vendor/bin/sail artisan db:seed
```

En el entorno `local`, la primera vez que se crea la cuenta `recepcion@hostalmanager.test`, la terminal solicita una contraseña sin mostrarla en pantalla. El modelo `User` aplica el cast `hashed` antes de guardarla. La cuenta queda vinculada al Hotel Restaurante Las Vegas con el nombre «Recepción Las Vegas» y el rol `staff`.

En `testing`, `DatabaseSeeder` ejecuta los tres primeros seeders y omite la cuenta de recepción. Las pruebas que llaman a `$this->seed()` necesitan los mismos 27 archivos WebP que el entorno local. Por eso las imágenes de demostración deben acompañar al código en el repositorio.

Si el establecimiento ya existe, puedes cargar únicamente los tipos, las habitaciones y las tarifas.

```bash
./vendor/bin/sail artisan db:seed --class=RoomCatalogSeeder
```

Si las nueve habitaciones ya existen, puedes cargar únicamente sus descripciones, fotografías y servicios.

```bash
./vendor/bin/sail artisan db:seed --class=RoomDetailsSeeder
```

## 5. Comprobación de los datos

Abre Tinker desde `aplicacion/`.

```bash
./vendor/bin/sail artisan tinker
```

Ejecuta cada consulta en una sola línea dentro de la misma sesión. Primero recupera el identificador del hotel para limitar las consultas a ese establecimiento.

```php
$id = DB::table('establishments')->where('slug', 'hotel-restaurante-las-vegas')->value('id');
```

### Habitaciones, capacidad y estado

```php
DB::table('rooms')->join('room_types', 'rooms.room_type_id', '=', 'room_types.id')->where('rooms.establishment_id', $id)->where('room_types.establishment_id', $id)->orderBy('rooms.number')->get(['rooms.number', 'room_types.name', 'room_types.capacity', 'rooms.operational_status']);
```

Comprueba que los números, tipos y capacidades coinciden con la tabla del apartado 1. Las habitaciones nuevas deben aparecer como `active`. Las que estuvieran en mantenimiento deben conservar el estado `maintenance`.

### Tarifas por tipo y año

```php
DB::table('room_rates')->join('room_types', 'room_rates.room_type_id', '=', 'room_types.id')->where('room_types.establishment_id', $id)->orderBy('room_types.capacity')->orderBy('room_rates.valid_from')->get(['room_types.name', 'room_rates.price_per_night', 'room_rates.valid_from', 'room_rates.valid_until']);
```

El catálogo inicial debe mostrar dos filas por tipo, una para 2026 y otra para 2027, con el mismo precio por noche en ambos años.

### Detalles de la habitación 201

Recupera la habitación por establecimiento y número. Conserva el resultado en `$habitacion` para las dos consultas siguientes.

```php
$habitacion = DB::table('rooms')->join('room_types', 'rooms.room_type_id', '=', 'room_types.id')->where('rooms.establishment_id', $id)->where('room_types.establishment_id', $id)->where('rooms.number', '201')->first(['rooms.id', 'rooms.number', 'room_types.name as tipo', 'room_types.capacity', 'room_types.description as descripcion_general', 'rooms.description as descripcion_individual']);
```

La habitación debe ser de tipo `Doble` y tener capacidad para dos personas. La descripción general indica que las camas están separadas. La descripción individual menciona el balcón con vistas al valle y el escritorio.

Consulta las tres imágenes por orden de presentación y comprueba sus rutas y textos alternativos.

```php
DB::table('room_images')->where('room_id', $habitacion->id)->orderBy('position')->get(['path', 'alt_text', 'position']);
```

Recupera los servicios a través de la tabla intermedia. Deben aparecer los 11 servicios de la habitación `201` indicados en el apartado 1.

```php
DB::table('amenities')->join('amenity_room', 'amenities.id', '=', 'amenity_room.amenity_id')->where('amenity_room.room_id', $habitacion->id)->orderBy('amenities.name')->pluck('amenities.name');
```

### Recuento tras repetir la carga

Ejecuta estos dos recuentos, sal de Tinker con `exit` y repite la carga completa con `./vendor/bin/sail artisan db:seed`. Abre Tinker de nuevo, recupera `$id` y repite las consultas para comparar los resultados.

```php
['tipos' => DB::table('room_types')->where('establishment_id', $id)->count(), 'habitaciones' => DB::table('rooms')->where('establishment_id', $id)->count(), 'tarifas' => DB::table('room_rates')->join('room_types', 'room_rates.room_type_id', '=', 'room_types.id')->where('room_types.establishment_id', $id)->count()];
```

Para contar los servicios del hotel, selecciona los identificadores distintos que aparecen en sus asignaciones. Así se excluyen los servicios utilizados únicamente por otros establecimientos.

```php
$rooms = DB::table('rooms')->where('establishment_id', $id)->pluck('id'); ['habitaciones_con_descripcion' => DB::table('rooms')->whereIn('id', $rooms)->whereNotNull('description')->count(), 'fotografias' => DB::table('room_images')->whereIn('room_id', $rooms)->count(), 'servicios' => DB::table('amenity_room')->whereIn('room_id', $rooms)->distinct()->count('amenity_id'), 'asociaciones' => DB::table('amenity_room')->whereIn('room_id', $rooms)->count()];
```

Si el hotel solo contiene los datos de demostración, ambos recuentos deben mantenerse tras repetir la carga.

| Dato | Resultado esperado |
|---|---:|
| Tipos de habitación | 3 |
| Habitaciones físicas | 9 |
| Tarifas anuales | 6 |
| Habitaciones con descripción individual | 9 |
| Fotografías | 27 |
| Servicios distintos asignados al hotel | 12 |
| Asociaciones entre servicios y habitaciones | 83 |
