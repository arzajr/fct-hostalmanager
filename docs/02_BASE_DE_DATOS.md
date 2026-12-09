# Base de datos de HostalManager

## 1. Alcance del modelo

HostalManager utiliza MariaDB para gestionar las reservas de habitaciones. Las migraciones se encuentran en `aplicacion/database/migrations/`.

El modelo de alojamiento comprende siete tablas. `establishments`, `room_types` y `rooms` describen el alojamiento disponible. `guests` y `reservations` registran quién se aloja, en qué habitación y durante qué fechas. `room_rates` contiene las tarifas por noche. La tabla `users` de Laravel se ha ampliado para vincular cada cuenta del personal con su establecimiento.

### Base de datos de pruebas

HostalManager utiliza `laravel` durante el desarrollo y `testing` para las pruebas automáticas. Esta separación permite que los tests que usan `RefreshDatabase` reconstruyan las tablas de `testing` sin afectar a las reservas guardadas en `laravel`.

En `aplicacion/phpunit.xml`, `DB_DATABASE` tiene el valor `testing`. Para comprobar qué base se abre realmente, `ConexionDePruebasTest` ejecuta `SELECT DATABASE()` y verifica que MariaDB devuelve `testing`. Este test es de solo lectura y puede ejecutarse por separado desde `aplicacion/`:

```bash
./vendor/bin/sail artisan test tests/Feature/ConexionDePruebasTest.php
```

La comprobación pasó. Al ejecutar la misma consulta desde Tinker en el entorno de desarrollo, MariaDB devolvió `laravel`.

## 2. Establecimientos, tipos de habitación y habitaciones

| Tabla | Qué representa | Reglas del esquema |
|---|---|---|
| `establishments` | Un establecimiento que ofrece alojamiento. | El `slug` es único. El teléfono, la dirección, la ciudad y el código postal son obligatorios. El correo electrónico es opcional. |
| `room_types` | Una categoría de alojamiento de un establecimiento, como `Doble`. | `establishment_id` referencia a `establishments.id`. La capacidad se almacena como entero sin signo. La descripción es opcional y `active` vale verdadero por defecto. |
| `rooms` | Una habitación física, como la `201` de Las Vegas. | `establishment_id` referencia a `establishments.id` y `room_type_id` a `room_types.id`. El número se almacena como texto, lo que permite conservar valores como `001` o `201A`. El estado operativo admite `active` y `maintenance`, con `active` como valor inicial. |

Un tipo puede agrupar varias habitaciones físicas. La capacidad se define en el tipo y se comparte entre sus habitaciones. El estado operativo se guarda en cada habitación, de modo que recepción puede marcar la `201` en mantenimiento y seguir ofreciendo otras habitaciones del mismo tipo.

### Unicidad por establecimiento

La migración `2026_11_28_190152_enforce_room_integrity_constraints` aplica dos índices únicos compuestos. Cada índice exige que la combinación de sus dos columnas sea única.

| Tabla | Columnas del índice único | Regla que aplica MariaDB |
|---|---|---|
| `rooms` | `establishment_id`, `number` | Cada número de habitación solo puede aparecer una vez dentro del mismo establecimiento. |
| `room_types` | `establishment_id`, `name` | Cada nombre de tipo solo puede aparecer una vez dentro del mismo establecimiento. |

Por ejemplo, Las Vegas y otro hostal pueden tener una habitación `201` y ofrecer un tipo `Doble`. Si se intenta registrar una segunda `201` en Las Vegas, MariaDB rechaza la operación porque se repetiría la pareja formada por el establecimiento y el número.

Los seeders utilizan estas mismas parejas para localizar registros con `updateOrInsert()`. Los índices garantizan la unicidad también cuando los datos se insertan o actualizan desde el panel o directamente en MariaDB.

### Coherencia entre la habitación y su tipo

Se conserva `rooms.establishment_id` para poder listar las habitaciones de un establecimiento sin consultar `room_types`. Las dos claves foráneas de `rooms` comprueban por separado que existen el establecimiento y el tipo. Por eso, el esquema actual permite asignar a una habitación del hotel A un tipo que pertenece al hotel B. En ese caso, la capacidad y las tarifas consultadas a través del tipo corresponderían al hotel B.

La decisión es controlar esta regla en Laravel. Al crear una habitación, cambiar su tipo o trasladarla de establecimiento, la aplicación deberá buscar el tipo por su `id` y por el `establishment_id` de la habitación. Si la consulta no devuelve una fila, deberá rechazar la operación. También deberá impedir el traslado de un tipo a otro establecimiento mientras tenga habitaciones asignadas.

Esta validación está pendiente de implementación. Para extender la garantía a las escrituras directas en MariaDB, se podría utilizar una clave foránea compuesta que vincule `(establishment_id, room_type_id)` de `rooms` con `(establishment_id, id)` de `room_types`.

## 3. Huéspedes y reservas

En el MVP, cada reserva web crea una ficha en `guests` con el nombre, los apellidos, el correo y el teléfono facilitados para esa estancia. `reservations.guest_id` enlaza la reserva con esa ficha. Si una persona vuelve a reservar, se crea otra ficha, aunque utilice el mismo correo. Así, cada reserva conserva los datos de contacto indicados al realizarla.

Cada fila de `reservations` vincula a un huésped con una habitación durante una estancia. Ambas tablas incluyen un identificador y marcas de creación y actualización.

| Dato de la reserva | Definición |
|---|---|
| Huésped | `guest_id` referencia a `guests.id`. Si el huésped regresa, la nueva reserva puede utilizar la misma ficha. |
| Habitación | `room_id` referencia a `rooms.id`. Una habitación puede aparecer en varias reservas a lo largo del tiempo. |
| Fechas | `check_in` indica el día de llegada y `check_out` el de salida. La restricción `chk_reservations_dates` de MariaDB exige `check_out > check_in` al crear o actualizar una reserva. La estancia mínima es de una noche y la última noche ocupada es la anterior a `check_out`. |
| Importe total | `total_price` guarda el precio acordado para la estancia como `DECIMAL(10, 2)`. |
| Estado | `status` admite `pending` (pendiente), `confirmed` (confirmada) y `cancelled` (cancelada). Su valor por defecto es `pending`. |

Si una huésped se aloja dos veces en la habitación `201`, se crean dos reservas con fechas distintas. Ambas conservan los mismos identificadores de huésped y habitación.

### Política de borrado

Las claves foráneas del modelo aplican `ON DELETE RESTRICT`. MariaDB rechaza el borrado de una fila mientras otra la referencie. Cancelar una reserva cambia su estado a `cancelled` y conserva sus vínculos con el huésped y la habitación.

| Registro que se intenta eliminar | Dependencias que impiden el borrado |
|---|---|
| Establecimiento | Una habitación, un tipo de habitación o una cuenta del personal vinculados mediante `establishment_id`. El borrado puede quedar bloqueado aunque el establecimiento nunca haya recibido reservas. |
| Tipo de habitación | Una habitación o una tarifa que lo referencie mediante `room_type_id`. |
| Huésped | Una reserva que lo referencie mediante `guest_id`, incluidas las canceladas. |
| Habitación | Una reserva que la referencie mediante `room_id`, cualquiera que sea su estado. |

## 4. Tarifas por tipo de habitación

Cada fila de `room_rates` define una tarifa para un tipo de habitación. `room_type_id` referencia a `room_types.id`, `price_per_night` almacena el precio por noche como `DECIMAL(10, 2)` y los campos `valid_from` y `valid_until` delimitan el periodo de vigencia. La tabla incluye un identificador y marcas de creación y actualización.

`reservations.total_price` conserva el importe acordado con el huésped. Una actualización posterior de `room_rates` no modifica el importe guardado en una reserva existente.

`ReservationPriceCalculator` calcula el importe noche a noche, desde el día de entrada hasta la noche anterior a la salida. Para cada noche busca las tarifas del tipo de habitación cuya vigencia incluya esa fecha. Tanto `valid_from` como `valid_until` son inclusivos.

Cada noche debe tener exactamente una tarifa aplicable. Si falta una tarifa o coinciden varias para la misma noche, el cálculo se interrumpe. En ese caso, la búsqueda omite la habitación y, si el huésped ya tenía abierto el formulario, la aplicación impide confirmar la reserva.

Si la tarifa cambia durante la estancia, cada noche se cobra al precio que le corresponde. Por ejemplo, una reserva con entrada el 30 de junio y salida el 3 de julio incluye tres noches. Si el precio cambia el 1 de julio, se cobra una noche al precio anterior y dos al nuevo.

Al confirmar la reserva, `ReservationService` guarda la suma en `reservations.total_price`. Ese importe se conserva aunque el establecimiento modifique sus tarifas más adelante.

## 5. Personal del establecimiento

La tabla `users` contiene las cuentas del personal. Cada cuenta pertenece a un establecimiento mediante la clave foránea obligatoria `establishment_id`, que referencia a `establishments.id`. El campo `role` admite `admin` y `staff`. Las cuentas nuevas reciben `staff` por defecto.

## 6. Disponibilidad y confirmación

Para ofrecer una habitación, su estado operativo debe ser `active` y debe estar disponible durante todas las noches solicitadas. Según la regla acordada, las reservas `pending` y `confirmed` bloquean esas noches. Una reserva `cancelled` deja de bloquearlas y se conserva en el historial.

Por ejemplo, una estancia del 10 al 12 ocupa las noches del 10 y del 11. Otra reserva puede comenzar el día 12 en la misma habitación, siempre que esté operativa y disponible para las noches de la nueva estancia.

Las reservas realizadas desde la web se confirman automáticamente. Antes de guardar la reserva, la aplicación comprueba que la habitación está activa, que no hay reservas `pending` o `confirmed` que se solapen con la estancia y que cada noche tiene una única tarifa aplicable. Si se cumplen estas condiciones, `ReservationService::crear()` guarda la reserva con estado `confirmed` y con el precio total calculado.

La columna `reservations.status` conserva `pending` como valor por defecto para las inserciones que omitan el estado. En el flujo web del MVP, el huésped recibe la confirmación al completar la reserva, sin intervención de recepción.

## 7. Decisiones y comprobaciones pendientes

| Cuestión | Qué queda por resolver |
|---|---|
| Alta y edición de tarifas | Queda pendiente decidir si se impedirá guardar periodos solapados para un mismo tipo de habitación. Actualmente, si dos tarifas cubren la misma noche, el cálculo de la estancia se interrumpe. |
| Tarifa sin fecha de fin | Decidir si se permitirá `valid_until = NULL` para representar vigencia indefinida y cómo se cerrará ese periodo al entrar en vigor otra tarifa. |
| Mantenimiento con reservas futuras | Definir cómo debe actuar recepción si una habitación que se quiere marcar en mantenimiento ya tiene reservas confirmadas y si es necesario reasignarlas antes del cambio. |

