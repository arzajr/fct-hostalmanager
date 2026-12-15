# Base de datos de HostalManager

## 1. Alcance del modelo

HostalManager utiliza MariaDB para gestionar las reservas de habitaciones. Las migraciones se encuentran en `aplicacion/database/migrations/`.

El modelo de alojamiento comprende diez tablas.

| Tabla | Finalidad |
|---|---|
| `establishments` | Identifica los establecimientos. |
| `room_types` | Define los tipos de habitación y su capacidad en cada establecimiento. |
| `rooms` | Identifica cada habitación física, su estado operativo y su descripción individual. |
| `room_images` | Guarda las rutas, los textos alternativos y el orden de las fotografías de cada habitación. |
| `amenities` | Define el catálogo de servicios y equipamiento común a los establecimientos. |
| `amenity_room` | Asocia cada habitación con los servicios de los que dispone. |
| `guests` | Guarda los datos de contacto facilitados por el huésped. |
| `reservations` | Vincula al titular de la reserva con una habitación, unas fechas de estancia, un número de huéspedes, un importe y un estado. |
| `room_rates` | Define los precios por noche y sus periodos de vigencia. |
| `users` | Vincula las cuentas del personal con su establecimiento y su rol. |

### Base de datos de pruebas

HostalManager utiliza `laravel` durante el desarrollo y `testing` para las pruebas automáticas. Esta separación permite que los tests que usan `RefreshDatabase` preparen sus propias tablas y datos sin afectar a las reservas de desarrollo.

En `aplicacion/phpunit.xml`, `DB_DATABASE` tiene el valor `testing`. Para comprobar qué base se abre realmente, `ConexionDePruebasTest` ejecuta `SELECT DATABASE()` y verifica que MariaDB devuelve `testing`. La prueba es de solo lectura y puede ejecutarse desde `aplicacion/`:

```bash
./vendor/bin/sail artisan test tests/Feature/ConexionDePruebasTest.php
```

Al ejecutar `SELECT DATABASE()` desde Tinker en el entorno de desarrollo, el resultado esperado es `laravel`.

## 2. Establecimientos, tipos de habitación y habitaciones

| Tabla | Qué representa | Reglas del esquema |
|---|---|---|
| `establishments` | Un establecimiento que ofrece alojamiento. | El `slug` es único. El teléfono, la dirección, la ciudad y el código postal son obligatorios. El correo electrónico es opcional. |
| `room_types` | Una categoría de alojamiento de un establecimiento, como `Doble`. | `establishment_id` referencia a `establishments.id`. La capacidad se almacena como entero sin signo. La descripción es opcional y `active` vale verdadero por defecto. |
| `rooms` | Una habitación física, como la `201` del Hotel Restaurante Las Vegas. | `establishment_id` referencia a `establishments.id` y `room_type_id` a `room_types.id`. El número se almacena como texto para conservar valores como `001` o `201A`. `operational_status` admite `active` y `maintenance`, con `active` como valor inicial. La descripción individual es opcional. |

Un tipo puede agrupar varias habitaciones físicas. La capacidad se define en el tipo y se comparte entre sus habitaciones. El estado operativo se guarda en cada habitación. Por ejemplo, recepción puede poner la `201` en mantenimiento y seguir ofreciendo otras habitaciones dobles.

### Unicidad por establecimiento

La migración `2026_11_28_190152_enforce_room_integrity_constraints` aplica dos índices únicos compuestos. En ambos casos, MariaDB comprueba la combinación de las dos columnas.

| Tabla | Columnas del índice único | Regla |
|---|---|---|
| `rooms` | `establishment_id`, `number` | Cada número de habitación solo puede aparecer una vez dentro del mismo establecimiento. |
| `room_types` | `establishment_id`, `name` | Cada nombre de tipo solo puede aparecer una vez dentro del mismo establecimiento. |

Las Vegas y otro hostal pueden tener una habitación `201` y ofrecer un tipo `Doble`. Dentro de Las Vegas, MariaDB rechaza una segunda habitación `201` porque repetiría la combinación de establecimiento y número.

`RoomCatalogSeeder` utiliza `updateOrInsert()` para crear o actualizar los tipos. Busca cada habitación por establecimiento y número, la crea si falta y conserva su estado si ya existe. Si la habitación pertenece a otro tipo, interrumpe la carga del catálogo. Los índices también garantizan la unicidad en las escrituras realizadas directamente en MariaDB.

### Coherencia entre la habitación y su tipo

`rooms.establishment_id` permite listar las habitaciones de un establecimiento sin consultar `room_types`. Las dos claves foráneas de `rooms` comprueban por separado que existen el establecimiento y el tipo. Por tanto, el esquema permite asignar a una habitación del hotel A un tipo que pertenece al hotel B. En ese caso, la capacidad y las tarifas consultadas a través del tipo corresponderían al hotel B.

Las consultas de disponibilidad, acceso al formulario y creación de reservas comprueban que la habitación y su tipo pertenecen al mismo establecimiento mediante un `JOIN` con dos condiciones:

- `rooms.room_type_id = room_types.id`.
- `rooms.establishment_id = room_types.establishment_id`.

Esta comprobación evita utilizar la capacidad o las tarifas de un tipo de habitación perteneciente a otro establecimiento durante el recorrido de reserva.

La validación prevista en Laravel consiste en buscar el tipo por su `id` y por el `establishment_id` de la habitación antes de crearla, cambiar su tipo o trasladarla. También queda pendiente impedir el traslado de un tipo a otro establecimiento mientras tenga habitaciones asignadas.

Para extender esta garantía a las escrituras directas en MariaDB, una opción sería vincular `(establishment_id, room_type_id)` de `rooms` con `(establishment_id, id)` de `room_types` mediante una clave foránea compuesta.

### Descripción general e individual

`room_types.description` recoge las características comunes de una categoría. `rooms.description` es un campo `TEXT` opcional para las particularidades de una habitación física. Ambos admiten `NULL`.

Por ejemplo, la descripción de `Doble` indica que hay dos camas separadas. La descripción de la `201` añade que la puerta acristalada se abre al balcón con vistas al valle y que junto a ella hay un escritorio. Las demás habitaciones dobles comparten la capacidad y las tarifas del tipo, pero pueden tener otras vistas y equipamiento.

### Fotografías por habitación

La relación entre `rooms` y `room_images` es de **uno a muchos (1:N)**. Una habitación puede tener varias fotografías o ninguna. Cada registro de imagen pertenece a una única habitación.

| Columna de `room_images` | Definición |
|---|---|
| `id` | Clave primaria autoincremental. |
| `room_id` | Clave foránea obligatoria a `rooms.id`. |
| `path` | `VARCHAR(255)` obligatorio. Ruta de la imagen relativa al directorio público de la aplicación. |
| `alt_text` | `VARCHAR(255)` obligatorio. Texto alternativo que describe el contenido de la fotografía. |
| `position` | `SMALLINT UNSIGNED` obligatorio. Determina el orden de la imagen dentro de la habitación. |
| `created_at`, `updated_at` | Marcas de creación y última actualización del registro. |

El índice `UNIQUE (room_id, position)` impide asignar dos fotografías a la misma posición dentro de una habitación. La `201` y la `202` pueden tener cada una su propia fotografía en la posición 1. La imagen de menor posición determina la portada prevista para el catálogo. Los datos de demostración empiezan en 1, aunque el tipo de la columna admite el 0.

Los archivos WebP se almacenan en el sistema de archivos. Por ejemplo, para la portada de la habitación `201`, el archivo está en `aplicacion/public/images/rooms/201/01.webp` y MariaDB guarda `images/rooms/201/01.webp`. Blade puede construir la URL con `asset($imagen->path)`. El vínculo con la habitación lo establece `room_id`, independientemente del nombre de la carpeta.

### Servicios y equipamiento

La relación entre `rooms` y `amenities` es de **muchos a muchos (N:M)**. Una habitación puede ofrecer varios servicios y un mismo servicio puede estar disponible en varias habitaciones. La tabla intermedia `amenity_room` registra cada asignación.

| Tabla | Columnas | Reglas del esquema |
|---|---|---|
| `amenities` | `id`, `name`, `created_at`, `updated_at` | `id` es la clave primaria. El nombre es obligatorio, admite hasta 100 caracteres y tiene una restricción `UNIQUE` para todo el catálogo. |
| `amenity_room` | `amenity_id`, `room_id` | Ambas columnas son obligatorias. Referencian a `amenities.id` y `rooms.id`, respectivamente. Juntas forman la clave primaria compuesta. |

La clave primaria `(amenity_id, room_id)` impide asignar dos veces el mismo servicio a una habitación. Por ejemplo, las habitaciones `201` y `202` comparten el registro «WiFi gratuito» mediante dos filas de `amenity_room`. El balcón se asigna a la `201` de forma independiente.

El catálogo de servicios es común a todos los establecimientos. Para obtener los servicios o las fotografías de una habitación concreta, se localiza primero la habitación por establecimiento y número. Después se utiliza su `id` para consultar las relaciones. Así se distinguen dos habitaciones con el mismo número en hoteles diferentes.

La carga de las descripciones, fotografías y servicios de demostración se detalla en [Datos de prueba](03_SEEDERS.md).

## 3. Huéspedes y reservas

En el flujo web del MVP, cada solicitud de reserva crea una ficha en `guests` con el nombre, los apellidos, el correo y el teléfono facilitados para esa estancia. Si una persona vuelve a reservar con el mismo correo, el formulario crea otra ficha. Por ejemplo, dos solicitudes para la habitación `201` pueden compartir `room_id` y tener distintos valores de `guest_id`.

Cada fila de `reservations` representa una estancia solicitada para una habitación. La creación del huésped y de su reserva se agrupa en una transacción. Si la habitación deja de estar disponible antes de completar la solicitud, se deshacen ambas operaciones.

| Columna de `reservations` | Definición |
|---|---|
| `id` | Identificador de la reserva. Se utiliza como número de referencia para el huésped y recepción. |
| `guest_id` | Clave foránea a `guests.id`. Identifica al titular de la reserva y su ficha de contacto. |
| `guest_count` | Entero pequeño sin signo (`SMALLINT UNSIGNED`), obligatorio y sin valor predeterminado. Almacena el número total de huéspedes de la estancia, incluido el titular. |
| `room_id` | Clave foránea a `rooms.id`. Una habitación puede aparecer en varias reservas a lo largo del tiempo. |
| `check_in` | Fecha de entrada. Es el primer día de la estancia. |
| `check_out` | Fecha de salida. La última noche ocupada es la anterior a esta fecha. |
| `status` | Admite `pending`, `confirmed` y `cancelled`. Su valor por defecto es `pending`. |
| `confirmation_expires_at` | `TIMESTAMP NULL`. Guarda el instante límite para confirmar la solicitud. |
| `confirmed_at` | `TIMESTAMP NULL`. Guarda el momento en que el huésped confirma la reserva. |
| `total_price` | `DECIMAL(10, 2)`. Guarda el importe calculado para la estancia al crear la solicitud. |
| `created_at`, `updated_at` | Marcas de creación y última actualización del registro. |

La restricción `chk_reservations_dates` exige que `check_out > check_in` tanto al insertar como al actualizar una reserva. La estancia mínima es de una noche.

### Ocupación y capacidad de las habitaciones

El modelo distingue entre la capacidad máxima de una habitación y la ocupación solicitada para una estancia.

| Campo | Responsabilidad |
|---|---|
| `room_types.capacity` | Número máximo de personas que admite una habitación de ese tipo. |
| `reservations.guest_count` | Número de personas que se alojarán durante una reserva concreta. |
| `reservations.guest_id` | Identificador del titular de la reserva. |

Una habitación doble con capacidad para dos personas puede reservarse para uno o dos huéspedes. En ambos casos se ocupa la habitación completa y se mantiene la tarifa establecida por habitación y noche.

Cada reserva dispone de un único titular. El número de huéspedes incluye al titular y a sus acompañantes, sin almacenar todavía los datos individuales de estos últimos.

La restricción `chk_reservations_guest_count` garantiza en MariaDB que la ocupación sea igual o superior a uno:

`CHECK (guest_count >= 1)`

La comprobación del límite superior se realiza en `ReservationService` dentro de la transacción de creación de la reserva, comparando la ocupación solicitada con la capacidad del tipo de habitación asociado.

La migración `2026_12_14_182315_add_guest_count_to_reservations_table.php` incorpora la columna a las reservas existentes mediante cuatro operaciones:

1. Creación temporal de la columna admitiendo valores nulos.
2. Asignación de un huésped a las reservas de prueba anteriores.
3. Conversión de la columna en obligatoria y sin valor predeterminado.
4. Incorporación de la restricción de ocupación mínima.

Esta estrategia permite conservar los registros anteriores y exige que las nuevas reservas indiquen explícitamente su ocupación.

### Plazo y fecha de confirmación

La migración `2026_12_11_162013_add_confirmation_fields_to_reservations_table` incorpora `confirmation_expires_at` y `confirmed_at`. Ambas columnas admiten `NULL` para conservar las reservas anteriores a la migración. Una reserva antigua con `status = 'confirmed'` sigue siendo válida aunque se desconozca el momento exacto de su confirmación.

En las nuevas solicitudes web, `ReservationService::crear()` asigna siempre el plazo de confirmación. Si la reserva se crea a las 18:00, queda en `pending`, con `confirmation_expires_at` a las 18:10 y `confirmed_at` a `NULL`. El enlace del correo utiliza esa misma fecha límite.

Si el huésped confirma a las 18:04, `status` pasa a `confirmed` y `confirmed_at` guarda las 18:04. La fecha límite original se conserva. Si recepción cancela la reserva más tarde, `updated_at` refleja la cancelación y `confirmed_at` permite consultar cuándo se había confirmado.

### Política de borrado

Las claves foráneas protegen los registros necesarios para conservar el historial de reservas. Cancelar una reserva cambia su estado a `cancelled` y conserva sus vínculos con el huésped y la habitación.

| Registro que se intenta eliminar | Dependencias que impiden el borrado |
|---|---|
| Establecimiento | Una habitación, un tipo de habitación o una cuenta del personal vinculados mediante `establishment_id`. El borrado puede quedar bloqueado aunque el establecimiento nunca haya recibido reservas. |
| Tipo de habitación | Una habitación o una tarifa que lo referencie mediante `room_type_id`. |
| Huésped | Una reserva que lo referencie mediante `guest_id`, incluidas las canceladas. |
| Habitación | Una reserva que la referencie mediante `room_id`, cualquiera que sea su estado. |
| Servicio | Una asignación en `amenity_room` que lo referencie mediante `amenity_id`. La clave foránea utiliza `ON DELETE RESTRICT`. |

Si una habitación carece de reservas y se elimina, MariaDB aplica `ON DELETE CASCADE` a sus filas de `room_images` y `amenity_room`. Los servicios de `amenities` y las asignaciones de las demás habitaciones se conservan. El borrado en cascada solo afecta a los registros de la base de datos. Los archivos físicos permanecen en el servidor.

## 4. Tarifas por tipo de habitación

Cada fila de `room_rates` define el precio por noche de un tipo de habitación durante un periodo. `room_type_id` referencia a `room_types.id`, `price_per_night` utiliza `DECIMAL(10, 2)` y `valid_from` y `valid_until` delimitan la vigencia. La tabla incluye un identificador y marcas de creación y actualización.

`ReservationPriceCalculator` calcula el importe noche a noche. El día de entrada se incluye y el de salida se excluye. Para cada noche debe existir exactamente una tarifa del tipo de habitación que cumpla `valid_from <= fecha <= valid_until`. Ambos extremos del periodo de la tarifa son inclusivos.

Si falta una tarifa o coinciden varias para la misma noche, el cálculo se interrumpe. La búsqueda omite esa habitación y, si el huésped ya tenía abierto el formulario, la aplicación impide registrar la solicitud.

Una estancia del 30 de junio al 3 de julio comprende las noches del 30 de junio, el 1 de julio y el 2 de julio. Si el precio cambia el 1 de julio, se cobra una noche al precio anterior y dos al nuevo.

`ReservationService::crear()` guarda la suma en `reservations.total_price` al crear la reserva pendiente. La confirmación por correo conserva ese importe. Los cambios posteriores en `room_rates` se aplican a los nuevos cálculos.

## 5. Personal del establecimiento

Cada cuenta de `users` pertenece a un establecimiento mediante la clave foránea obligatoria `establishment_id`, que referencia a `establishments.id`. El campo `role` admite `admin` y `staff`. Las cuentas nuevas reciben `staff` por defecto.

En el panel de recepción, el establecimiento de una reserva se obtiene a través de su habitación. Las consultas y las operaciones de cancelación utilizan `rooms.establishment_id` para limitar el acceso al establecimiento de la cuenta autenticada.

## 6. Disponibilidad, confirmación y caducidad

### Fechas que se solapan

Dos estancias de la misma habitación se solapan cuando se cumplen las dos condiciones siguientes:

```sql
check_out > entrada_solicitada
AND check_in < salida_solicitada
```

Una estancia del 10 al 12 ocupa las noches del 10 y del 11. Otra puede comenzar el día 12 en esa misma habitación. Para ofrecerla, la habitación debe estar operativa, tener capacidad suficiente para el grupo, disponer de tarifa para todas las noches y carecer de reservas que bloqueen el periodo solicitado.

### Estados que bloquean la habitación

| Estado en MariaDB | Condición en el momento de la consulta | Estado mostrado en recepción | ¿Bloquea las fechas solapadas? |
|---|---|---|---|
| `pending` | La hora actual es anterior a `confirmation_expires_at` | Pendiente | Sí |
| `pending` | La hora actual es igual o posterior a `confirmation_expires_at` | Caducada | No |
| `confirmed` | Cualquier valor de las fechas de confirmación | Confirmada | Sí |
| `cancelled` | Cualquier valor de las fechas de confirmación | Cancelada | No |

«Caducada» es un estado derivado. La fila permanece en `pending` y la aplicación compara la hora actual con el vencimiento guardado. Si el plazo termina a las 18:10:00, en ese mismo segundo la solicitud deja de admitir confirmación y de bloquear la habitación. La liberación funciona sin una tarea periódica de actualización.

### Creación y confirmación de una solicitud

1. `ReservationService::crear()` bloquea la fila de la habitación mediante `lockForUpdate()` dentro de una transacción. Comprueba el estado operativo, la capacidad y los solapamientos antes de calcular el precio e insertar la reserva pendiente.
2. Una vez guardados el huésped y la reserva, la aplicación envía el enlace temporal firmado al correo facilitado. El identificador de la reserva y `confirmation_expires_at` permiten generar el enlace sin almacenar un token adicional en la tabla.
3. Al abrir el enlace con `GET`, el huésped consulta el resumen. Al pulsar «Confirmar reserva», se envía un `POST` y se vuelve a comprobar la vigencia de la solicitud.
4. `ReservationService::confirmar()` actualiza la fila únicamente si sigue en `pending` y `confirmation_expires_at` es posterior a la hora actual. En esa misma operación asigna `status = 'confirmed'` y registra `confirmed_at`. Repetir la petición conserva la hora de la primera confirmación.

Si el servidor de correo rechaza el envío con una respuesta SMTP `5xx`, la aplicación cambia la reserva a `cancelled` siempre que siga pendiente. La habitación vuelve a estar disponible inmediatamente para esas fechas, siempre que cumpla las demás condiciones. Si se pierde la respuesta del servidor y el resultado del envío es incierto, la solicitud conserva su plazo original. Así, un enlace que haya llegado al huésped sigue siendo utilizable hasta su vencimiento.

### Hora de reintento en la búsqueda

Cuando una búsqueda queda sin resultados, la aplicación puede indicar a partir de qué hora conviene volver a consultar. Para calcularla considera habitaciones activas, con capacidad suficiente para el número de huéspedes solicitado, tarifas disponibles para toda la estancia y cuyo único impedimento sean solicitudes pendientes vigentes.

Una habitación cuya capacidad sea inferior a la ocupación solicitada queda excluida del cálculo, aunque tenga una solicitud pendiente próxima a caducar.

Si varias solicitudes pendientes bloquean distintas noches de una misma habitación, se toma **la última caducidad de esa habitación**. Si hay varias habitaciones candidatas, se muestra **la primera de esas horas**. La hora es orientativa porque cualquiera de los huéspedes podría confirmar antes de que venza su plazo.

### Efectos en recepción y mantenimiento

Recepción puede cancelar una reserva confirmada o una solicitud pendiente vigente de su establecimiento. Si el plazo vence con el panel abierto, el servidor rechaza la cancelación. Al volver a cargar la tarjeta, la solicitud figura como «Caducada».

Recepción también puede pasar una habitación a `maintenance`. El cambio se guarda y el panel muestra un aviso cuando existe una reserva en curso o futura con `check_out` posterior al día actual que esté confirmada o pendiente dentro de plazo. Una solicitud caducada deja de producir ese aviso. Las reservas existentes conservan la habitación que tenían asignada.

## 7. Decisiones y comprobaciones pendientes

| Cuestión | Situación actual y decisión pendiente |
|---|---|
| Coherencia entre habitación y tipo | Las claves foráneas comprueban la existencia de ambos registros. Queda por implementar la validación que exige que pertenezcan al mismo establecimiento al crear, editar o trasladar habitaciones y tipos. |
| Alta y edición de tarifas | El calculador detecta si dos tarifas cubren la misma noche. Queda por decidir si también se impedirá guardar periodos solapados para un mismo tipo de habitación. |
| Tarifa sin fecha de fin | Queda por decidir si se admitirá `valid_until = NULL` para representar una tarifa indefinida y cómo se cerrará su vigencia al introducir otra. |
| Reasignación por mantenimiento | El panel permite cambiar el estado operativo y avisa si hay reservas afectadas. Queda por definir cómo debe gestionarse una posible reasignación de habitación. |
