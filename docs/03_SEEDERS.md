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

## 2. Orden de ejecución y relaciones

`DatabaseSeeder` ejecuta los seeders en el siguiente orden.

| Orden | Seeder | Función |
|---|---|---|
| 1 | `EstablishmentSeeder` | Crea o actualiza el establecimiento, sus datos de contacto y su dirección. |
| 2 | `RoomCatalogSeeder` | Carga los tipos de habitación, las habitaciones físicas y las tarifas del hotel. |
| 3 | `StaffUserSeeder` | Prepara la cuenta de recepción solo cuando el entorno es `local`. |

Los dos últimos seeders buscan el establecimiento por el `slug` `hotel-restaurante-las-vegas`. Si no lo encuentran, interrumpen la ejecución con una excepción.

Para cada tipo de habitación, `RoomCatalogSeeder` recupera el identificador de `room_types` y lo guarda en `rooms.room_type_id` y `room_rates.room_type_id`. El número de habitación se almacena como texto y se busca dentro del establecimiento. Así, dos hoteles pueden tener una habitación `201` sin compartir el mismo registro.

## 3. Qué ocurre al repetir la carga

| Tabla | Criterio de búsqueda | Comportamiento |
|---|---|---|
| `establishments` | `slug` | Crea el hotel o actualiza sus datos. |
| `room_types` | `establishment_id` y `name` | Utiliza `updateOrInsert()` para crear el tipo o actualizar su capacidad y descripción. |
| `rooms` | `establishment_id` y `number` | Crea las habitaciones que faltan con estado `active`. Si la habitación ya pertenece al tipo previsto, conserva su estado, incluido `maintenance`. Si pertenece a otro tipo, detiene la carga del catálogo. |
| `room_rates` | Tipo de habitación y periodos que se solapan con el año de carga | Inserta la tarifa si el año está libre. Si hay una sola tarifa con las mismas fechas y el mismo precio, la conserva. Cualquier otra coincidencia detiene la carga del catálogo. |
| `users` | `email` | Busca la cuenta con `firstOrNew()`. Si ya existe, actualiza el nombre, el rol y el establecimiento, y conserva la contraseña. |

Por ejemplo, si la tarifa de la habitación doble para 2026 ya es de 60 € y se cambia el precio del seeder a 65 €, la siguiente ejecución detectará el conflicto y conservará la tarifa existente.

`RoomCatalogSeeder` agrupa los cambios de tipos, habitaciones y tarifas en una transacción. Si se produce una excepción, se deshacen los cambios de esa ejecución del catálogo. La transacción no incluye la carga del establecimiento ni la cuenta de recepción. El catálogo tampoco modifica los huéspedes ni las reservas existentes.

## 4. Ejecución con Laravel Sail

Desde `aplicacion/`, con los contenedores en marcha y las migraciones aplicadas, ejecuta la carga completa.

```bash
./vendor/bin/sail artisan db:seed
```

En el entorno `local`, la primera vez que se crea la cuenta `recepcion@hostalmanager.test`, la terminal solicita una contraseña sin mostrarla en pantalla. El modelo `User` aplica el cast `hashed` antes de guardarla. La cuenta queda vinculada al Hotel Restaurante Las Vegas con el nombre «Recepción Las Vegas» y el rol `staff`.

En el entorno `testing`, `DatabaseSeeder` carga el establecimiento y el catálogo, y omite la cuenta de recepción. Así, las pruebas que ejecutan `$this->seed()` pueden continuar sin solicitar una contraseña.

Si el establecimiento ya existe, puedes cargar únicamente el catálogo.

```bash
./vendor/bin/sail artisan db:seed --class=RoomCatalogSeeder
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

### Recuento tras repetir la carga

Para comprobar que la carga no duplica registros, ejecuta el siguiente recuento antes y después de repetir `RoomCatalogSeeder`. Si sales de Tinker, vuelve a definir `$id` al abrir la nueva sesión.

```php
['tipos' => DB::table('room_types')->where('establishment_id', $id)->count(), 'habitaciones' => DB::table('rooms')->where('establishment_id', $id)->count(), 'tarifas' => DB::table('room_rates')->join('room_types', 'room_rates.room_type_id', '=', 'room_types.id')->where('room_types.establishment_id', $id)->count()];
```

Si el hotel solo contiene los datos de demostración, el resultado esperado en ambas ejecuciones es el siguiente.

```php
[
    'tipos' => 3,
    'habitaciones' => 9,
    'tarifas' => 6,
]
```
