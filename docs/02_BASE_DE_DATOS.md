# Base de datos de HostalManager

## 1. Alcance del modelo

HostalManager utiliza MariaDB para gestionar las reservas de habitaciones. Las migraciones se encuentran en `aplicacion/database/migrations/`.

El modelo de alojamiento comprende siete tablas. `establishments`, `room_types` y `rooms` describen el alojamiento disponible. `guests` y `reservations` registran quién se aloja, en qué habitación y durante qué fechas. `room_rates` contiene las tarifas por noche. La tabla `users` de Laravel se ha ampliado para vincular cada cuenta del personal con su establecimiento.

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

Cada fila de `guests` representa la ficha de un huésped. El nombre, los apellidos, el correo electrónico y el teléfono son obligatorios. El teléfono se almacena como texto de hasta 30 caracteres para conservar prefijos y ceros iniciales.

Cada fila de `reservations` vincula a un huésped con una habitación durante una estancia. Ambas tablas incluyen un identificador y marcas de creación y actualización.

| Dato de la reserva | Definición |
|---|---|
| Huésped | `guest_id` referencia a `guests.id`. Si el huésped regresa, la nueva reserva puede utilizar la misma ficha. |
| Habitación | `room_id` referencia a `rooms.id`. Una habitación puede aparecer en varias reservas a lo largo del tiempo. |
| Fechas | `check_in` indica el día de llegada y `check_out` el de salida. La regla de negocio exige al menos una noche. La última noche ocupada es la anterior a `check_out`. Queda pendiente comprobar si MariaDB exige también que `check_out` sea posterior a `check_in`. |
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

Para la lógica de reservas se han acordado las siguientes reglas, pendientes de implementación en Laravel:

- **Creación de una reserva pendiente.** Cada noche de la estancia debe tener un precio inequívoco. Si falta una tarifa o hay varias aplicables sin un criterio de prioridad, se rechaza la creación. El total mostrado al huésped se guarda en `total_price`.
- **Confirmación.** Se conserva el importe acordado al crear la reserva, aunque el establecimiento haya actualizado sus tarifas desde entonces.
- **Cambio de fechas o habitación.** Al modificar una reserva pendiente, se vuelven a comprobar la disponibilidad y las tarifas de la nueva estancia. El cambio solo se guarda cuando todas las noches tienen precio y el huésped acepta el nuevo total.

## 5. Personal del establecimiento

La tabla `users` contiene las cuentas del personal. Cada cuenta pertenece a un establecimiento mediante la clave foránea obligatoria `establishment_id`, que referencia a `establishments.id`. El campo `role` admite `admin` y `staff`. Las cuentas nuevas reciben `staff` por defecto.

## 6. Disponibilidad y confirmación

Para ofrecer una habitación, su estado operativo debe ser `active` y debe estar disponible durante todas las noches solicitadas. Según la regla acordada, las reservas `pending` y `confirmed` bloquean esas noches. Una reserva `cancelled` deja de bloquearlas y se conserva en el historial.

Por ejemplo, una estancia del 10 al 12 ocupa las noches del 10 y del 11. Otra reserva puede comenzar el día 12 en la misma habitación, siempre que esté operativa y disponible para las noches de la nueva estancia.

El esquema permite almacenar el estado operativo y las fechas y el estado de las reservas. Queda pendiente implementar en Laravel la comprobación de disponibilidad para evitar reservas incompatibles y aplicar la confirmación automática cuando se cumplan las condiciones.

## 7. Decisiones y comprobaciones pendientes

| Cuestión | Qué queda por resolver |
|---|---|
| Solapamiento de tarifas | Decidir si se rechazan dos periodos coincidentes para el mismo tipo y, si se admiten, qué tarifa tiene prioridad. |
| Cambio de tarifa durante la estancia | Definir cómo se interpretan los extremos de cada periodo y cómo se suman las noches. Una reserva del 30 de junio al 3 de julio incluye las noches del 30, del 1 y del 2. Si la tarifa cambia el 1 de julio, corresponde calcular una noche al primer precio y dos al segundo. |
| Tarifa sin fecha de fin | Decidir si se permitirá `valid_until = NULL` para representar vigencia indefinida y cómo se cerrará ese periodo al entrar en vigor otra tarifa. |
| Mantenimiento con reservas futuras | Definir cómo debe actuar recepción si una habitación que se quiere marcar en mantenimiento ya tiene reservas confirmadas y si es necesario reasignarlas antes del cambio. |
| Fechas de la estancia | Validar las fechas en Laravel y comprobar si MariaDB dispone de `CHECK (check_out > check_in)`. Si falta, añadir la restricción mediante una migración. |