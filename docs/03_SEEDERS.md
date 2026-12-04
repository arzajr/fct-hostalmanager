# Datos de prueba de HostalManager

## 1. Qué datos se cargan

Los seeders de `aplicacion/database/seeders/` preparan un caso de prueba reproducible. El Hotel Restaurante Las Vegas dispone de una habitación `201` de tipo `Doble`, con capacidad para dos personas. Para ese tipo de habitación hay una tarifa de 60 € por noche del 1 de enero al 31 de diciembre de 2026.

| Seeder | Tabla | Campos con los que busca la fila | Datos que carga |
|---|---|---|---|
| `EstablishmentSeeder` | `establishments` | `slug` | Hotel Restaurante Las Vegas, datos de contacto y dirección. |
| `RoomTypeSeeder` | `room_types` | `establishment_id` y `name` | Tipo `Doble`, capacidad de 2 personas y descripción de las camas. |
| `RoomSeeder` | `rooms` | `establishment_id` y `number` | Habitación física `201`, vinculada al tipo `Doble`. |
| `RoomRateSeeder` | `room_rates` | `room_type_id`, `valid_from` y `valid_until` | Tarifa de `60.00` por noche para 2026. |

## 2. Cómo se relacionan los seeders

`EstablishmentSeeder` localiza el hotel por el slug `hotel-restaurante-las-vegas`. Una vez creado el establecimiento, `RoomTypeSeeder` recupera su identificador y lo utiliza para registrar el tipo `Doble` en ese hotel. Así, otro establecimiento puede tener su propio tipo con el mismo nombre.

`RoomSeeder` busca el tipo `Doble` dentro de Las Vegas y guarda su identificador en `rooms.room_type_id` al cargar la habitación `201`. El número de habitación se guarda como texto.

`RoomRateSeeder` también necesita que exista el tipo `Doble` de Las Vegas. Guarda su identificador en `room_rates.room_type_id`, con `valid_from = 2026-01-01`, `valid_until = 2026-12-31` y `price_per_night = 60.00`. La tarifa se puede compartir entre todas las habitaciones de ese tipo. Por eso este seeder puede ejecutarse en cuanto exista el tipo, aunque todavía no se haya creado la habitación `201`.

## 3. Qué ocurre al repetir la carga

Los cuatro seeders utilizan `updateOrInsert()`. Laravel busca una fila con los campos del primer array. Si la encuentra, aplica los valores del segundo array. Si no encuentra ninguna, inserta una fila con los datos de ambos.

En la tarifa, el tipo de habitación y las dos fechas forman el criterio de búsqueda. El precio es el dato actualizable. Por ejemplo, si se cambia el precio del seeder a `65.00` y se mantienen el tipo y las fechas, la siguiente ejecución actualiza la tarifa de ese periodo.

## 4. Ejecución con Laravel Sail

Desde `aplicacion/`, con los contenedores en marcha y las migraciones aplicadas, ejecuta la carga completa:

```bash
sail artisan db:seed
```

`DatabaseSeeder.php` ejecuta los cuatro seeders en este orden:

1. `EstablishmentSeeder` crea o actualiza el Hotel Restaurante Las Vegas.
2. `RoomTypeSeeder` crea o actualiza el tipo `Doble` de ese establecimiento.
3. `RoomSeeder` crea o actualiza la habitación `201` de tipo `Doble`.
4. `RoomRateSeeder` crea o actualiza la tarifa de 60 € por noche para ese tipo durante 2026.

La carga completa ya incluye la tarifa. Si el establecimiento y el tipo `Doble` ya existen y quieres volver a cargar únicamente la tarifa, ejecuta:

```bash
sail artisan db:seed --class=RoomRateSeeder
```
## 5. Comprobación de los datos

Para consultar el caso de prueba, abre Tinker desde `aplicacion/`:

```bash
sail artisan tinker
```

Dentro de Tinker, esta consulta relaciona la habitación con su establecimiento, su tipo y la tarifa de 2026:

```php
DB::table('rooms')
    ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
    ->join('room_types', 'rooms.room_type_id', '=', 'room_types.id')
    ->join('room_rates', 'room_rates.room_type_id', '=', 'room_types.id')
    ->where('establishments.slug', 'hotel-restaurante-las-vegas')
    ->where('rooms.number', '201')
    ->where('room_rates.valid_from', '2026-01-01')
    ->where('room_rates.valid_until', '2026-12-31')
    ->get([
        'establishments.name as hotel',
        'rooms.number as habitacion',
        'room_types.name as tipo',
        'room_types.capacity as capacidad',
        'room_rates.price_per_night as precio_por_noche',
    ]);
```

| Hotel | Habitación | Tipo | Capacidad | Precio por noche esperado |
|---|---|---|---|---|
| Hotel Restaurante Las Vegas | 201 | Doble | 2 | 60.00 |

También se comprobó el precio mediante una transacción en Tinker. El valor inicial era `60.00`. Tras abrir la transacción y actualizar la fila, una nueva consulta devolvió `65.00`. Después de `DB::rollBack()`, la misma consulta volvió a devolver `60.00`.