# Diario de desarrollo de HostalManager

## Octubre de 2026 · Comprobación de salud de MariaDB

Durante la primera preparación del entorno, el contenedor de MariaDB estaba en ejecución, pero Docker mostraba el estado `unhealthy`.

Al revisar la salida de la comprobación encontré el mensaje `Unknown healthcheck option ping`. La opción `ping` era incompatible con el script utilizado. Configuré en `compose.yaml` el comando `healthcheck.sh --connect --innodb_initialized` y comprobé con `docker compose ps` que MariaDB pasaba al estado `healthy`.



## 24 de noviembre de 2026 · Creación de la aplicación base

Creé la aplicación base de Laravel 13 en `aplicacion/` usando Composer desde un contenedor temporal de Docker. Antes de guardarla, comprobé con `git add --dry-run` qué archivos incluiría Git. Verifiqué que se incluían `.env.example` y `composer.lock`, y que `.env` y `vendor/` quedaban excluidos.

Commit de referencia: `febe555`.



## 25 de noviembre de 2026 · Primer arranque con Sail y MariaDB

### Objetivo

Arrancar HostalManager con Laravel Sail, comprobar la conexión con MariaDB y abrir la aplicación desde el navegador.

### Configuración y arranque

Instalé Sail 1.71.0 como dependencia de desarrollo y generé `compose.yaml` con los servicios `laravel.test` y `mariadb`. Cambié la etiqueta de la imagen de MariaDB de `11` a `11.4` para ajustarla al diseño del proyecto.

La imagen de aplicación generada por Sail utiliza PHP 8.5. Anoté esta diferencia respecto al PHP 8.3 indicado en el diagrama de arquitectura para actualizar la documentación técnica.

Ejecuté `./vendor/bin/sail up -d`. Durante el arranque apareció un aviso al intentar descargar `sail-8.5/app`. La salida final mostró `Built`: Docker había construido la imagen localmente y pudo iniciar ambos contenedores. Con `./vendor/bin/sail ps` comprobé que Laravel estaba en ejecución y que MariaDB aparecía como `healthy`.

### Incidencia al abrir la aplicación

Al abrir `http://localhost` por primera vez, Laravel mostró el error `Table 'laravel.sessions' doesn't exist`.

El nombre de la tabla en el error me permitió localizar el problema. Laravel había conseguido conectar con MariaDB y ejecutar una consulta en la base `laravel`. Faltaba la tabla `sessions`, que la aplicación intentaba consultar para cargar la sesión del navegador.

Ejecuté `./vendor/bin/sail artisan migrate` para crear las tablas iniciales y recargué la página. Esta vez apareció la bienvenida de Laravel.

### Resultado

El entorno local quedó operativo. Comprobé que el navegador llega al contenedor de Laravel por el puerto 80 y que Laravel puede consultar MariaDB. La incidencia me ayudó a distinguir dos comprobaciones: el estado `healthy` indica que el servicio de base de datos está preparado, y las migraciones crean las tablas que necesita la aplicación.

Commit de referencia: `4c9f775`.


## 26 de noviembre de 2026 · Migraciones de establecimientos, tipos de habitación y habitaciones

Hoy creé las tres primeras tablas propias de HostalManager en MariaDB. Empecé por
`establishments`, continué con `room_types` y terminé con `rooms`. Elegí ese
orden porque cada tipo de habitación pertenece a un establecimiento y cada
habitación hace referencia tanto a su establecimiento como a su tipo.

### Tabla `establishments`

Desde `~/fct-hostalmanager/aplicacion`, generé el archivo de migración con Artisan.

```bash
./vendor/bin/sail artisan make:migration create_establishments_table
```

Decidí que el teléfono, la dirección, la ciudad y el código postal fueran
obligatorios para registrar un establecimiento. De esta forma, cada hostal
tiene una ubicación y un teléfono de contacto. El correo electrónico es
opcional. También definí `slug` como único para que dos establecimientos
no puedan compartir el mismo identificador en la URL.

```php
Schema::create('establishments', function (Blueprint $table) {
    $table->id();
    $table->string('name', 150);
    $table->string('slug', 150)->unique();
    $table->string('email', 255)->nullable();
    $table->string('phone', 30);
    $table->string('address', 255);
    $table->string('city', 100);
    $table->string('postal_code', 20);
    $table->timestamps();
});
```

Antes de aplicar la migración, revisé el SQL que generaría Laravel.

```bash
./vendor/bin/sail artisan migrate --pretend
```

En la salida comprobé que `email` admitía `NULL` y que los campos obligatorios
aparecían como `NOT NULL`. También observé que Laravel generaba un `CREATE TABLE`
para crear la tabla y un `ALTER TABLE` para añadir la restricción de unicidad
de `slug`.

A continuación, apliqué la migración en MariaDB.

```bash
./vendor/bin/sail artisan migrate
```

```text
2026_11_26_164838_create_establishments_table ... 59.36ms DONE
```

### Alias de Sail en WSL

Para abreviar los comandos, añadí este alias al final de `~/.bashrc`.

```bash
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'
```

Cargué la nueva configuración en la terminal que tenía abierta y probé el alias
desde la carpeta `aplicacion/`.

```bash
source ~/.bashrc
sail artisan migrate --pretend
```

Artisan respondió `Nothing to migrate`. En ese momento ya había aplicado la
migración de `establishments` y todavía no había creado la de `room_types`.

### Tabla `room_types`

Generé la migración para guardar los tipos de habitación que ofrece cada
establecimiento, por ejemplo, «Doble» con capacidad para dos personas.

```bash
sail artisan make:migration create_room_types_table
```

```php
Schema::create('room_types', function (Blueprint $table) {
    $table->id();
    $table->foreignId('establishment_id')->constrained();
    $table->string('name', 100);
    $table->unsignedTinyInteger('capacity');
    $table->text('description')->nullable();
    $table->boolean('active')->default(true);
    $table->timestamps();
});
```

Definí `establishment_id` como clave foránea que apunta a `establishments.id`.
Así, MariaDB exige que el establecimiento exista antes de registrar un tipo de
habitación asociado a él.

Al revisar la migración con `sail artisan migrate --pretend`, vi que faltaban
`description` y `active` en el SQL. Había escrito las dos líneas en VS Code,
pero todavía no había guardado el archivo. Lo guardé y repetí la comprobación.
Esta vez aparecieron la descripción opcional y el campo `active` con valor
predeterminado `1` (`true`). Después ejecuté `sail artisan migrate`.

### Tabla `rooms`

Generé la migración para las habitaciones físicas de cada establecimiento,
como la habitación `201`.

```bash
sail artisan make:migration create_rooms_table
```

```php
Schema::create('rooms', function (Blueprint $table) {
    $table->id();
    $table->foreignId('establishment_id')->constrained();
    $table->foreignId('room_type_id')->constrained();
    $table->string('number', 20);
    $table->enum('operational_status', ['active', 'maintenance'])->default('active');
    $table->text('description')->nullable();
    $table->timestamps();
});
```

Guardé el número de puerta como texto para conservar identificadores como
`001` o `201A`. Para el estado operativo elegí un `ENUM` con dos valores:
`active` y `maintenance`. Una habitación se registra como `active` por defecto.
Este campo permite indicar si está en mantenimiento. Para saber si está libre
durante una estancia, más adelante consultaré las reservas de esas fechas.

Antes de aplicar la migración, ejecuté `sail artisan migrate --pretend`.
Revisé los valores del `ENUM` y comprobé el destino de las dos claves foráneas
en las cláusulas `REFERENCES` del SQL.

| Columna de `rooms` | Columna a la que hace referencia |
|---|---|
| `establishment_id` | `establishments.id` |
| `room_type_id` | `room_types.id` |

Por último, ejecuté `sail artisan migrate` para crear `rooms` en MariaDB.

### Cierre de la sesión

Quedaron creadas `establishments`, `room_types` y `rooms`. El siguiente paso
será cargar un establecimiento, un tipo de habitación y una habitación de
ejemplo mediante un seeder.

Queda pendiente actualizar el diagrama relacional para reflejar las decisiones
que cambiaron respecto al diseño inicial: el teléfono, la dirección y la ciudad
pasaron a ser obligatorios, y `rooms.operational_status` pasó de `VARCHAR(20)`
a `ENUM('active', 'maintenance')`.

### Carga de datos de prueba con seeders

Creé tres seeders en `aplicacion/database/seeders/` para representar un caso de prueba: la habitación `201` del Hotel Restaurante Las Vegas, de tipo `Doble` y con capacidad para dos personas.

Los ejecuté primero de forma individual. Empecé por el establecimiento porque necesitaba su `id` para registrar el tipo de habitación. Después utilicé ambos identificadores para crear la habitación física.

| Seeder | Registro de prueba | Campos utilizados para localizarlo |
|---|---|---|
| `EstablishmentSeeder` | Hotel Restaurante Las Vegas | `slug` |
| `RoomTypeSeeder` | Tipo `Doble`, para dos personas y con camas separadas | `establishment_id` y `name` |
| `RoomSeeder` | Habitación `201` de tipo `Doble` | `establishment_id` y `number` |

En los tres seeders utilicé `updateOrInsert()` para poder repetir la carga. El primer array indica cómo localizar el registro y el segundo contiene los datos que quiero guardar. Por ejemplo, el seeder busca la habitación por su establecimiento y su número de puerta. Si encuentra la `201`, actualiza su `room_type_id`. Si es nueva, la crea con los datos de ambos arrays.

Para obtener las claves foráneas utilicé `value('id')`. Busqué el hotel por su `slug` y el tipo `Doble` por el nombre y el identificador del hotel. Así, los seeders funcionan aunque MariaDB asigne identificadores distintos en otra instalación.

### Comprobación de las relaciones

Desde Tinker consulté la habitación `201`. Utilicé un `join` para recuperar el nombre del hotel mediante `rooms.establishment_id` y otro para recuperar el tipo mediante `rooms.room_type_id`. La consulta devolvió una sola fila:

| Habitación | Establecimiento | Tipo |
|---|---|---|
| `201` | Hotel Restaurante Las Vegas | Doble |

### Ejecución conjunta y cierre de la sesión

En `DatabaseSeeder.php` quité la llamada que creaba el usuario de ejemplo y configuré el método `run()` para ejecutar los tres seeders en orden:

```php
$this->call([
    EstablishmentSeeder::class,
    RoomTypeSeeder::class,
    RoomSeeder::class,
]);
```

Desde `aplicacion/`, repetí la carga completa con un único comando:

```bash
sail artisan db:seed
```

Los tres seeders terminaron con `DONE` en el orden previsto. La habitación `201` quedó preparada como dato de prueba para el módulo de reservas. Queda pendiente actualizar el diagrama relacional con los cambios anotados al crear las migraciones.

Commits de referencia: `5d4a288`, `c370b1f`.

## 27 de noviembre de 2026 · Huéspedes, reservas, tarifas y personal del establecimiento

Retomé el diagrama con la habitación `201` como ejemplo. Si una huésped vuelve a alojarse en ella, se crea una reserva con otras fechas y se reutilizan la ficha de la huésped y el registro de la habitación. Como `rooms` ya existía, creé primero `guests` y después `reservations`. Así, las dos tablas referenciadas por la reserva ya existían al ejecutar su migración.

### Creación y revisión de las migraciones

| Tabla | Trabajo realizado |
|---|---|
| `guests` | Creé la ficha del huésped con `first_name`, `last_name`, `email` y `phone` obligatorios. Definí el teléfono como texto de hasta 30 caracteres para conservar prefijos, espacios y ceros iniciales. |
| `reservations` | Vinculé cada reserva con `guests.id` mediante `guest_id` y con `rooms.id` mediante `room_id`. Para reservar la `201` se guarda el identificador interno de la habitación. Añadí `check_in`, `check_out`, `status` y `total_price`. Durante la revisión corregí una declaración duplicada de `check_in`. |
| `room_rates` | Definí el precio por noche en `price_per_night` y su periodo de vigencia mediante `valid_from` y `valid_until`. Corregí el nombre de la clave foránea a `room_type_id`, que referencia `room_types.id`. Así, las habitaciones del mismo tipo comparten la tarifa correspondiente al periodo. |
| `users` | Inspeccioné la tabla con `sail artisan db:table users` y comprobé en Tinker que contenía **0 usuarios**. Con `Schema::table()` añadí la clave foránea obligatoria `establishment_id` y el campo `role`, que admite `admin` y `staff`, con `staff` por defecto. En `down()` definí la retirada de la clave foránea antes de eliminar las dos columnas añadidas. |

Las tres tablas nuevas incluyen `id`, `created_at` y `updated_at`. Para `price_per_night` y `total_price` utilicé `DECIMAL(10, 2)`, con diez dígitos en total y dos posiciones decimales.

Desde `aplicacion/`, revisé el SQL con `sail artisan migrate --pretend` para comprobar los tipos, los valores por defecto y las referencias generadas por `constrained()`. Después ejecuté `sail artisan migrate`. Con ello quedaron representadas en MariaDB las **siete tablas del modelo**. Creé seis mediante migraciones propias y amplié la tabla `users` que Laravel ya había creado.

### Confirmación, disponibilidad y precio de la reserva

Revisé la propuesta inicial de confirmación automática y decidí que **recepción confirmará las solicitudes desde el panel de administración**. Una solicitud nueva nace en `pending`. Para la consulta de disponibilidad, decidí que `pending` y `confirmed` bloquean las noches solicitadas y que `cancelled` las libera. El día de salida queda disponible para otra entrada. La comprobación de disponibilidad, la confirmación desde el panel y el aviso al huésped quedan pendientes de implementación.

También definí cuándo se fija el precio. Para crear una reserva pendiente, cada noche debe tener un precio inequívoco. El total que ve el huésped se guarda en `reservations.total_price` y se mantiene si el hotel actualiza sus tarifas antes o después de confirmar. Al guardar un importe calculado, asumí el riesgo de que quede desactualizado si cambia la estancia. Por eso, si se modifican las fechas o la habitación de una reserva pendiente, la aplicación deberá volver a comprobar la disponibilidad, recalcular el total y obtener la aceptación del huésped antes de guardar el cambio.

### Comprobación de claves foráneas e índices

Después de aplicar las migraciones, inspeccioné `rooms`, `room_types`, `users` y `reservations` con `sail artisan db:table`. En las cuatro tablas comprobé que las claves foráneas mostraban `restrict / restrict` para actualización y borrado.

Esta comprobación aclaró dos consecuencias para el proyecto. MariaDB impide eliminar un establecimiento mientras tenga una habitación, un tipo de habitación o una cuenta de personal vinculada, aunque nunca haya recibido reservas. También impide eliminar un huésped o una habitación mientras alguna reserva los referencie. **Cancelar una reserva libera las noches y conserva el historial**, porque la fila sigue vinculada al huésped y a la habitación.

Al revisar los índices encontré una diferencia respecto al `slug` único de `establishments`. `RoomSeeder` localiza una habitación por `establishment_id` y `number`, y `RoomTypeSeeder` localiza un tipo por `establishment_id` y `name`. Comprobé que ninguna de las dos tablas tiene un índice único sobre esa pareja. Por tanto, MariaDB permite registrar dos habitaciones `201` o dos tipos `Doble` dentro del mismo hotel. La inspección demuestra que el esquema admite duplicados.

Detecté además que las dos claves foráneas de `rooms` comprueban por separado que existen el establecimiento y el tipo de habitación. Esto permite asignar a una habitación de un hotel un tipo que pertenece a otro. Decidí conservar `rooms.establishment_id` para consultar directamente las habitaciones de cada hotel y validar la coincidencia en Laravel al crear o modificar la habitación. También habrá que impedir el traslado de un tipo a otro establecimiento mientras tenga habitaciones asignadas. Una escritura directa en MariaDB podría eludir esa validación.

### Seeders y cierre de la sesión

Como práctica, recorrí con `foreach` un array con los tipos Individual, Doble y Triple y sus capacidades de 1, 2 y 3 personas. El dato de prueba que comprobé en Tinker fue la habitación `201` del Hotel Restaurante Las Vegas, vinculada al tipo Doble.

Actualicé `02_BASE_DE_DATOS.md` con las restricciones comprobadas, las reglas acordadas y las decisiones pendientes. Dejé identificados los siguientes pasos:

- **Integridad de los datos.** Comprobar si hay números de habitación o nombres de tipo repetidos dentro de un mismo establecimiento. Verificar también si existe el `CHECK` de fechas y si alguna reserva incumple `check_out > check_in`. Después, preparar una migración nueva para añadir los dos `UNIQUE` compuestos y el `CHECK` si falta. Preví validar las fechas también en Laravel para poder explicar el error al usuario.
- **Tarifas.** Decidir cómo tratar periodos solapados, cómo calcular una estancia que atraviesa un cambio de tarifa y si `valid_until` puede quedar vacío para expresar una vigencia indefinida.
- **Mantenimiento.** Definir qué debe hacer recepción si una habitación pasa a `maintenance` y ya tiene reservas confirmadas para fechas futuras.
- **Documentación.** Actualizar el diagrama relacional con el esquema aplicado y reflejar en la documentación funcional el flujo de solicitud del huésped y confirmación por recepción.

Commit de referencia: `5bbe558`.

## 28 de noviembre de 2026 · Unicidad de habitaciones y tipos por establecimiento

Tomé la habitación `201` de Las Vegas como ejemplo para definir la regla de numeración. Si otro hostal tiene una habitación `201`, ambas pueden coexistir porque pertenecen a establecimientos distintos. Dentro de Las Vegas, en cambio, registrar una segunda habitación con ese número supondría duplicarla. Apliqué el mismo criterio a los nombres de los tipos de habitación, como `Doble`.

Creé la migración `2026_11_28_190152_enforce_room_integrity_constraints`. En el método `up()` añadí dos índices únicos compuestos:

- En `rooms`, la combinación de `establishment_id` y `number` identifica cada número de habitación dentro de su establecimiento.
- En `room_types`, la combinación de `establishment_id` y `name` impide registrar dos tipos con el mismo nombre dentro de un establecimiento.

En `down()` utilicé `dropUnique()` con las columnas de cada índice para poder revertir el cambio.

Antes de aplicar la migración, ejecuté `sail artisan migrate --pretend`. La primera simulación solo mostró el nombre de la migración. Al repetirla aparecieron las dos sentencias `ALTER TABLE` y comprobé que cada una incluía la pareja de columnas prevista. Después apliqué los cambios con `sail artisan migrate`.

Hasta ahora, los seeders utilizaban esas parejas de valores para localizar registros con `updateOrInsert()`. Con los índices aplicados, MariaDB también impide los duplicados cuando se insertan o actualizan datos por otras vías.

Commit de referencia: `5ab643f`.

## 29 de noviembre de 2026 · Pruebas de unicidad de habitaciones y tipos por establecimiento

Desde Laravel Tinker comprobé las dos restricciones de la migración `2026_11_28_190152_enforce_room_integrity_constraints`. Utilicé la habitación `201` y el tipo `Doble` de Las Vegas como referencia. Ejecuté las inserciones dentro de transacciones para poder deshacer los datos de prueba con `DB::rollBack()`.

| Prueba | Resultado observado |
|---|---|
| Registrar otra habitación `201` en Las Vegas (`id = 1`). | MariaDB rechazó la pareja `1-201` con el error `1062` e identificó el índice `rooms_establishment_id_number_unique`. |
| Crear el tipo `Doble` en un segundo hostal (`id = 2`). | MariaDB aceptó la inserción y asignó al tipo el `id = 2`. |
| Registrar la habitación `201` en el segundo hostal con su propio tipo `Doble`. | `insert()` devolvió `true`. La habitación `201` pudo coexistir en ambos establecimientos. |
| Crear un segundo tipo `Doble` en el hostal de prueba, cambiando la capacidad de 2 a 3. | MariaDB rechazó la pareja `2-Doble` con el error `1062` e identificó el índice `room_types_establishment_id_name_unique`. Cambiar la capacidad no alteró el resultado porque el índice comprueba únicamente el establecimiento y el nombre. |

Al terminar, ejecuté `DB::rollBack()` para deshacer la creación del hostal de prueba, su tipo `Doble` y su habitación `201`. Comprobé que la consulta `DB::table('establishments')->where('id', $hotelPruebaId)->exists()` devolvía `false`.

Los cuatro casos confirmaron que cada establecimiento puede tener su propia numeración de habitaciones y su propio catálogo de tipos, y que MariaDB rechaza los duplicados dentro de cada uno.

### Tarifa de prueba de 2026 para el tipo Doble

Creé `RoomRateSeeder` para cargar en `room_rates` una tarifa de 60 € por noche para el tipo `Doble` de Las Vegas, con vigencia del 1 de enero al 31 de diciembre de 2026. Primero localicé el establecimiento por su `slug` y después busqué el tipo por `establishment_id` y `name`. Así, la tarifa queda vinculada al tipo `Doble` del hostal correcto aunque otro establecimiento utilice el mismo nombre.

Utilicé `updateOrInsert()` con `room_type_id`, `valid_from` y `valid_until` como criterio de búsqueda. Dejé `price_per_night` como valor actualizable. De este modo, al repetir el seeder con otro precio para el mismo tipo y periodo, se actualiza la tarifa existente.

Ejecuté `sail artisan db:seed --class=RoomRateSeeder` y comprobé en Tinker que la tarifa tenía un precio de `60.00`. Para probar una modificación sin alterar el dato de prueba, abrí una transacción con `DB::beginTransaction()`, cambié el precio a `65.00` y volví a consultarlo en MariaDB. Después ejecuté `DB::rollBack()` y repetí la consulta sobre la misma fila. El precio volvió a `60.00`.

### Cálculo del precio de una estancia con `ReservationPriceCalculator`

Partí de una estancia en la habitación `201` con entrada el 10 de diciembre y salida el 12. Antes de escribir el código, calculé el resultado esperado: se cobran las noches del 10 y del 11, a 60 € cada una, por lo que el total debe ser de 120 €.

Primero probé el cálculo en Tinker. Buscar una tarifa que cubriera toda la estancia funcionaba para el ejemplo de diciembre, pero dejaba fuera un caso importante: el precio puede cambiar entre una noche y la siguiente. Para resolverlo, recorrí las fechas con un `for`, desde la entrada hasta la noche anterior a la salida. En cada vuelta consulté `room_rates` por tipo de habitación y por fecha, incluyendo tanto `valid_from` como `valid_until` en el periodo de vigencia.

Tras comprobar el recorrido, creé `aplicacion/app/Services/ReservationPriceCalculator.php` y trasladé la lógica al método `calculate()`. El método recibe el identificador del tipo de habitación y las fechas de entrada y salida como objetos `DateTimeImmutable`. Inicialicé el total antes del bucle, sumé el precio de cada noche dentro de él y coloqué el `return` después de la última vuelta. Así, el método solo devuelve un importe cuando ha podido calcular la estancia completa.

Para cada noche exigí exactamente una tarifa. Si la consulta devuelve cero filas o más de una, el método lanza una `RuntimeException` que identifica la fecha y el motivo. También añadí una validación al inicio: si la salida es igual o anterior a la entrada, lanza una `InvalidArgumentException`. Sin esa comprobación, el bucle daría cero vueltas y devolvería un precio de 0 €.

| Caso probado en Tinker | Resultado observado |
|---|---|
| Entrada el 10/12/2026 y salida el 12/12/2026. | `calculate()` devolvió 120 € por dos noches a 60 €. |
| Entrada el 31/12/2026 y salida el 01/01/2027. | El cálculo dio 60 €. La noche del 31 estaba cubierta y el día de salida quedó fuera del cálculo. |
| Entrada el 31/12/2026 y salida el 02/01/2027, sin tarifa para enero. | El método indicó que faltaba la tarifa del `2027-01-01` y descartó el cálculo parcial. |
| Dos tarifas vigentes para el tipo `Doble` la noche del 31/12/2026. | El método detectó el solapamiento y se detuvo en la primera noche. |
| Entrada y salida el 10/12/2026. | El método indicó que la salida debe ser posterior a la entrada. |
| Entrada el 31/12/2026 y salida el 02/01/2027, con una tarifa temporal de 80 € para el 1 de enero. | `calculate()` devolvió 140 €: 60 € por la noche del 31 y 80 € por la del 1. |

Utilicé transacciones para introducir las tarifas temporales y las deshice con `DB::rollBack()`. El cálculo quedó probado como servicio independiente. Su integración con la creación de reservas y el guardado del importe en `reservations.total_price` queda para la siguiente fase.

## 30 de noviembre de 2026 · Detección de solapamientos entre reservas

Creé el servicio `RoomAvailabilityService` en `aplicacion/app/Services/`. Su método `haySolapamiento()` recibe el identificador de una habitación y las fechas de entrada y salida. Lo probé desde Laravel Tinker con la habitación `201` del Hotel Restaurante Las Vegas.

Primero consulté una estancia del 10 al 12 de diciembre con la habitación sin reservas y obtuve `false`. Después abrí una transacción y creé un huésped y una reserva confirmada para esas fechas. Al consultar una segunda estancia del 11 al 13, obtuve `true` porque ambas ocupaban la noche del 11.

Comprobé los dos límites de la reserva. Una estancia del 8 al 10 y otra del 12 al 14 devolvieron `false` en ambos casos. El día de salida de un huésped puede coincidir con el día de entrada del siguiente porque cada uno ocupa noches distintas.

Para comprobar el efecto del estado, mantuve las fechas de la consulta del 11 al 13 y cambié únicamente el estado de la reserva existente. Con `pending` seguí obteniendo `true`. Al pasarla a `cancelled`, obtuve `false`.

Por último, probé una estancia con entrada y salida el mismo día y otra con la salida anterior a la entrada. En ambos casos, el servicio lanzó `InvalidArgumentException` con el mensaje «La salida debe ser posterior a la entrada».

Los ocho casos dieron el resultado esperado. Cerré la prueba con `DB::rollBack()` y consulté por separado los identificadores de la reserva y del huésped. Ambas llamadas a `exists()` devolvieron `false`, lo que confirmó que la transacción había deshecho las dos inserciones.

## 2 de diciembre de 2026 · Disponibilidad de una habitación

Añadí `estaDisponible()` a `RoomAvailabilityService` y reutilicé `haySolapamiento()` para comprobar las reservas que bloquean la estancia. En Tinker localicé la habitación `201` del Hotel Restaurante Las Vegas por establecimiento y número. Su ID era `1` y estaba en estado `active`.

Probé una estancia con entrada el 15 y salida el 17 de diciembre de 2026. Para esas dos noches, `haySolapamiento()` devolvió `false` y `estaDisponible()` devolvió `true`. Abrí una transacción, cambié la habitación a `maintenance` y repetí ambas consultas con las mismas fechas. El solapamiento siguió dando `false`, pero la disponibilidad pasó a `false`. Deshice el cambio con `DB::rollBack()` y comprobé que la habitación había vuelto a `active`.

### Primera creación de una reserva desde Tinker

Con la habitación `201` de nuevo en estado `active`, probé a crear una reserva para Ana Prueba del 15 al 17 de diciembre de 2026. Reutilicé `ReservationPriceCalculator::calculate()` con el tipo de la habitación y obtuve `120.0`, el importe esperado por dos noches a 60 €.

Dentro de una transacción, bloqueé la fila de la habitación con `lockForUpdate()`, comprobé su disponibilidad y calculé el precio antes de guardar la reserva. En esa sesión de Tinker, la inserción devolvió el ID `2`. Consulté la fila y comprobé que tenía el estado `confirmed` y el importe `120.00` en `total_price`. Al volver a ejecutar `estaDisponible()` para las mismas fechas, el resultado pasó de `true` a `false`.

### Incorporación del flujo a ReservationService

Trasladé el código probado en Tinker a `aplicacion/app/Services/ReservationService.php`. Añadí `RoomAvailabilityService` y `ReservationPriceCalculator` al constructor para reutilizar las reglas de disponibilidad y precio. Comprobé con `app(\App\Services\ReservationService::class)` que Laravel podía crear el servicio con ambas dependencias.

Implementé el método `crear()`, que recibe el ID del huésped, el ID de la habitación y las fechas de entrada y salida. Agrupé las operaciones dentro de `DB::transaction()` en este orden:

1. Busco la habitación por su ID y bloqueo su fila con `lockForUpdate()`. Si la habitación no existe, lanzo una excepción.
2. Compruebo las fechas con `estaDisponible()`. Si la habitación está ocupada o en mantenimiento, interrumpo la operación.
3. Calculo el importe de la estancia a partir del `room_type_id`. Si el cálculo falla, la operación se detiene antes de insertar la reserva.
4. Guardo la reserva como `confirmed`, con el importe calculado en `total_price`, y devuelvo el ID generado mediante `insertGetId()`.

Coloqué el bloqueo antes de la consulta de disponibilidad para que dos solicitudes que utilicen `crear()` sobre la misma habitación comprueben las fechas por turnos. El bloqueo se libera al terminar la transacción.

### Incidencia al reutilizar los datos de prueba

Al abrir una nueva sesión de Tinker, intenté repetir la reserva con el huésped `2`. Esperaba que el servicio rechazara las fechas por estar ocupadas, pero la ejecución llegó a la inserción y MariaDB devolvió el error `1452` de la clave foránea `reservations_guest_id_foreign`.

Revisé los datos de la prueba. La consulta del huésped `2` devolvió `null` y la búsqueda de reservas solapadas para la habitación `201` devolvió una colección vacía. Esto explicaba ambos resultados: las fechas estaban libres y la inserción fallaba porque el huésped indicado no existía. Volví a crear a Ana Prueba y guardé en `$huespedId` el nuevo ID devuelto por `insertGetId()`, que fue `3`.

### Verificación de la reserva y rechazo del segundo intento

Con el huésped creado, ejecuté el método del servicio:

```php
$reservaId = app(\App\Services\ReservationService::class)->crear($huespedId, 1, '2026-12-15', '2026-12-17');
```

El método devolvió `4`. Consulté la reserva por ese ID y comprobé los valores guardados:

| ID de reserva | ID de huésped | ID de habitación | Entrada | Salida | Estado | Precio total |
|---|---|---|---|---|---|---|
| `4` | `3` | `1` | `2026-12-15` | `2026-12-17` | `confirmed` | `120.00 €` |

Repetí la llamada a `crear()` con el mismo huésped, la misma habitación y las mismas fechas. El servicio lanzó la excepción prevista: `La habitación no está disponible para esas fechas.`

Por último, conté las reservas confirmadas de la habitación `201` con entrada el 15 y salida el 17 de diciembre. El resultado fue `1`. Así comprobé que el primer intento había guardado la reserva con su precio y que el segundo se había rechazado antes de insertar otra fila.

## 3 de diciembre de 2026 · Consulta de disponibilidad desde el navegador

Conecté el servicio de disponibilidad con un formulario web. Tomé como referencia la reserva `4`, que había dejado confirmada el día anterior para la habitación `201` del Hotel Restaurante Las Vegas, con entrada el 15 y salida el 17 de diciembre.

### Ruta, formulario y validación de fechas

Añadí la ruta `GET /disponibilidad` y creé la vista `disponibilidad.blade.php` con los campos de entrada y salida y el botón «Buscar». Primero comprobé que, al enviar el formulario, el navegador incluía las fechas en la URL: `/disponibilidad?entrada=2026-12-15&salida=2026-12-17`.

Después conecté la ruta con `DisponibilidadController@index` y verifiqué la asociación con `sail artisan route:list --path=disponibilidad`. Dejé que la primera visita mostrara el formulario vacío. Para las búsquedas, añadí la validación de ambos campos y exigí que la salida fuera posterior a la entrada.

Probé a introducir el 17 de diciembre en ambos campos. La página mostró «La salida debe ser posterior a la entrada.» y, gracias a `old()`, conservó las dos fechas para poder corregir la búsqueda.

### Integración con el servicio de disponibilidad

Desde el controlador consulté las habitaciones del establecimiento por su `slug`, `hotel-restaurante-las-vegas`. Para cada habitación, llamé a `RoomAvailabilityService::estaDisponible()` con su ID y las fechas validadas. Cuando el servicio devolvía `true`, añadía el número de la habitación a la lista que se mostraría en el navegador.

En la primera prueba convertí las fechas a `DateTimeImmutable` y la llamada falló porque `estaDisponible()` esperaba recibir la entrada como `string`. Revisé la llamada y pasé ambas fechas directamente desde los datos validados, que ya tenían el formato `Y-m-d` esperado por el servicio.

### Comprobación con la habitación 201

Antes de mostrar los resultados en Blade, utilicé `dd($disponibles)` para comprobar qué devolvía el controlador. Del 15 al 17 de diciembre obtuve una lista vacía. Al cambiar la búsqueda al intervalo del 17 al 19, obtuve `["201"]`.

Retiré `dd()`, pasé la lista a la vista y repetí ambas búsquedas desde el formulario:

| Entrada | Salida | Resultado observado |
|---|---|---|
| 15/12/2026 | 17/12/2026 | La página mostró «No hay habitaciones disponibles para estas fechas.». |
| 17/12/2026 | 19/12/2026 | La página mostró «Habitación 201». |

Con estas dos búsquedas comprobé desde el navegador que la reserva `4` bloqueaba las noches del 15 y del 16 y que la habitación admitía una nueva entrada el mismo día 17. También verifiqué que, al abrir `/disponibilidad` sin fechas, aparecía únicamente el formulario.

La explicación de la consulta y sus casos de prueba se recoge en [Consulta de disponibilidad de habitaciones](05_CONSULTA_DE_DISPONIBILIDAD.md).

### Creación y confirmación de una reserva desde el navegador

Amplié la lista de habitaciones disponibles con un enlace **Reservar**. Hasta ese momento, el controlador enviaba a Blade únicamente el número de cada habitación. Pasé a conservar también su ID para poder mostrar «Habitación 201» y utilizar su identificador interno (`1`) al abrir el formulario. El enlace mantiene las fechas de entrada y salida elegidas en la búsqueda.

Creé `ReservaController` y la vista `reservas/create.blade.php`. La petición `GET /habitaciones/{habitacionId}/reservar` llega al método `create()`, que valida las fechas, busca la habitación dentro del Hotel Restaurante Las Vegas y obtiene su `room_type_id` para calcular el precio con `ReservationPriceCalculator::calculate()`. Para este servicio convertí las fechas validadas a `DateTimeImmutable`.

Probé el recorrido con la habitación `201`, con entrada el 17 y salida el 19 de diciembre de 2026. La página mostró la habitación elegida, ambas fechas y un total de **120,00 €**, correspondiente a dos noches a 60 €. Añadí también un enlace para volver a la búsqueda conservando las fechas.

### Datos del huésped y envío del formulario

Añadí al formulario los campos de nombre, apellidos, correo electrónico y teléfono. Configuré el envío mediante `POST` a la misma dirección de la habitación. La ruta `reservas.store` dirige la petición al método `store()`. El formulario incluye `@csrf` y envía la entrada y la salida mediante dos campos ocultos.

Antes de conectar el guardado, utilicé temporalmente `dd($habitacionId, $datos)` para comprobar qué recibía el controlador. Obtuve el ID `1` y los seis valores esperados: las dos fechas y los cuatro datos del huésped. Una vez comprobado el envío, retiré `dd()` y cambié el texto del botón a **Confirmar reserva**.

### Guardado del huésped y de la reserva

En `store()` validé los datos recibidos y comprobé que la habitación pertenecía al establecimiento. Agrupé el alta del huésped y la llamada a `ReservationService::crear()` dentro de una misma transacción. Primero inserté la ficha en `guests`, recuperé su ID con `insertGetId()` y lo pasé al servicio junto con el ID de la habitación y las fechas.

Reutilicé así el flujo que había probado el día anterior en Tinker. En el momento de confirmar, el servicio bloquea la fila de la habitación, vuelve a comprobar su disponibilidad y calcula el importe que guarda en `reservations.total_price`. El precio mostrado en el formulario sirve para que el huésped revise la estancia antes de enviarla.

Confirmé desde el navegador la reserva de la `201` del **17 al 19 de diciembre**. La aplicación volvió a la página de disponibilidad y mostró el número de reserva generado. Al repetir la búsqueda para esas mismas fechas, la habitación dejó de aparecer entre los resultados.

### Prueba con dos pestañas y comprobación en MariaDB

Para comprobar qué ocurre cuando la disponibilidad cambia mientras se rellena el formulario, abrí en dos pestañas la reserva de la habitación `201` del **19 al 21 de diciembre**. Ambas mostraban la misma estancia antes de que se confirmara ninguna reserva.

| Acción | Resultado observado |
|---|---|
| Confirmé la reserva desde la primera pestaña. | La aplicación mostró el mensaje de confirmación con el número de reserva. |
| Sin recargar la segunda pestaña, envié el formulario con los datos de otro huésped. | La aplicación volvió a la búsqueda con las fechas seleccionadas y mostró «La habitación ya no está disponible para esas fechas.». |

Por último, comprobé los datos desde Tinker. El recuento de reservas confirmadas para `room_id = 1` del 19 al 21 de diciembre devolvió `1`. La búsqueda del correo utilizado en el segundo intento devolvió `false` en `guests`. Con estas dos consultas verifiqué que se conservó la primera reserva y que la transacción deshizo el alta del huésped cuyo intento fue rechazado.

## Panel de recepción y cancelación de reservas

### Revisión del acceso y creación de la cuenta de recepción

Empecé comprobando si la aplicación ya tenía un inicio de sesión. Ejecuté `sail artisan route:list --path=login` y no obtuve coincidencias. Después revisé el listado completo de rutas para comprobar si el acceso estaba registrado con otro nombre. Entre las siete rutas existentes estaban las de disponibilidad y reserva del huésped, pero todavía no había una entrada al panel de recepción.

Revisé `app/Models/User.php`. El modelo ya heredaba de `Authenticatable` y tenía configurado el atributo `password` con el cast `hashed`. Desde Tinker consulté los campos `id`, `role` y `establishment_id` de los usuarios existentes. El resultado fue `[]`. Busqué el Hotel Restaurante Las Vegas por su `slug`, `hotel-restaurante-las-vegas`, y comprobé que su ID en la base de desarrollo era `1`.

Creé `database/seeders/StaffUserSeeder.php` para preparar la cuenta `recepcion@hostalmanager.test`. El seeder busca el establecimiento por su `slug` y detiene la ejecución si no lo encuentra. Utilicé `User::firstOrNew()` para localizar la cuenta por correo y asigné directamente el nombre, el rol `staff` y el `establishment_id` obtenido. Si la cuenta es nueva, el seeder pide la contraseña por terminal con la escritura oculta, comprueba que no esté vacía y la asigna al modelo para que Laravel guarde su hash. Si vuelvo a ejecutar el seeder, reutiliza la cuenta y conserva su contraseña.

Ejecuté `sail artisan db:seed --class=StaffUserSeeder` y comprobé desde Tinker que la cuenta se había guardado con `role = staff` y `establishment_id = 1`.

### Inicio de sesión y protección del panel

Creé `LoginController` y la vista `resources/views/auth/login.blade.php`. Registré `GET /login` para mostrar el formulario y `POST /login` para procesarlo. Comprobé con `sail artisan route:list --path=login` que ambas rutas apuntaban a los métodos `create()` y `store()` del controlador.

El formulario envía el correo y la contraseña e incluye `@csrf`. En `store()` validé los campos y utilicé `Auth::attempt()` para comprobar las credenciales. Si el intento falla, el controlador vuelve al formulario con el mensaje «El correo o la contraseña son incorrectos.». La vista muestra los errores y recupera el correo mediante `old('email')`. Si las credenciales son válidas, el controlador regenera el identificador de sesión y redirige a `/panel/reservas`.

Antes de implementar el listado, protegí `GET /panel/reservas` con el middleware `auth` y dejé como respuesta provisional el texto «Panel de recepción». Así pude comprobar el acceso por separado en una ventana privada.

| Prueba | Resultado observado |
|---|---|
| Abrí `/panel/reservas` sin iniciar sesión. | La aplicación me redirigió a `/login`. |
| Introduje el correo de recepción con una contraseña incorrecta. | Vi el mensaje de error. El formulario conservó el correo y dejó vacía la contraseña. |
| Introduje las credenciales correctas. | Llegué a `/panel/reservas` y vi el texto «Panel de recepción». |

### Listado de reservas por establecimiento

Creé `app/Http/Controllers/Panel/ReservaController.php` para las operaciones de recepción. En `routes/web.php` lo importé con el alias `PanelReservaController`, ya que el flujo público del huésped también utiliza una clase llamada `ReservaController`.

En el método `index()` obtuve el establecimiento con `$request->user()->establishment_id`. Como cada reserva está vinculada a una habitación mediante `room_id`, uní `reservations` con `rooms` y filtré por `rooms.establishment_id`. Seleccioné también `rooms.number` con el alias `room_number` para que recepción pudiera ver el número de la habitación. Ordené los resultados por fecha de entrada y, en caso de empate, por ID de reserva.

Conecté la ruta protegida con `index()` y creé `resources/views/panel/reservas/index.blade.php`. La tabla muestra el número de reserva, la habitación, la entrada, la salida, el estado y el precio total. Utilicé `@forelse` para mostrar un mensaje cuando el establecimiento no tiene reservas.

En la sesión de Las Vegas aparecieron cinco reservas de la habitación `201`. Este era su estado antes de probar la cancelación desde el panel:

| Reserva | Entrada | Salida | Estado | Precio total |
|---|---|---|---|---|
| 4 | 15/12/2026 | 17/12/2026 | `confirmed` | 120,00 € |
| 5 | 17/12/2026 | 19/12/2026 | `cancelled` | 120,00 € |
| 7 | 17/12/2026 | 19/12/2026 | `confirmed` | 120,00 € |
| 6 | 19/12/2026 | 21/12/2026 | `cancelled` | 120,00 € |
| 8 | 19/12/2026 | 21/12/2026 | `confirmed` | 120,00 € |

Para comprobar el filtro, consulté `establishments` desde Tinker. Como solo existía Las Vegas, creé un segundo establecimiento con el nombre «Hostal de prueba» y el `slug` `hostal-prueba-panel`. MariaDB le asignó el ID `3`. Después creé la cuenta `recepcion.prueba@hostalmanager.test` y comprobé que tenía el rol `staff` y `establishment_id = 3`.

Conservé la sesión de Las Vegas en la ventana privada y entré con la segunda cuenta en una ventana normal. El panel del Hostal de prueba mostró «Todavía no hay reservas en este establecimiento.». Las cinco reservas de Las Vegas quedaron fuera de su listado.

### Cancelación de una reserva propia

Registré `PATCH /panel/reservas/{reservaId}/cancelar` con el nombre `panel.reservas.cancelar`, el middleware `auth` y la restricción `whereNumber('reservaId')`. Verifiqué con `sail artisan route:list --path=panel/reservas` que Laravel reconocía tanto la ruta de consulta como la de cancelación.

En `Panel\ReservaController::cancelar()` obtuve el establecimiento del usuario conectado y preparé una consulta con los IDs de sus habitaciones. La actualización exige que coincidan el ID de la reserva solicitada, una habitación de ese establecimiento y un estado `pending` o `confirmed`. Si se cumplen las tres condiciones, cambia el estado a `cancelled` y actualiza `updated_at`. La fila permanece en `reservations` para poder consultar el historial.

Utilicé el número de filas actualizadas para decidir qué mensaje mostrar al volver al listado. Si se modifica una reserva, el controlador envía la confirmación con su número. Si se modifican cero filas, envía el aviso «No se ha podido cancelar la reserva.». Esto cubre también un segundo intento sobre una reserva que ya está cancelada.

Añadí la columna «Acciones» a la tabla. Para cada reserva pendiente o confirmada, Blade genera un formulario con `@csrf` y `@method('PATCH')` que apunta al ID de esa fila. Ajusté a siete columnas el mensaje del listado vacío e incorporé los mensajes de sesión `confirmacion` y `aviso`. Antes de cancelar, comprobé que el botón aparecía en las reservas `4`, `7` y `8`. Las reservas `5` y `6`, que ya estaban canceladas, tenían la celda de acciones vacía.

### Comprobación de la cancelación y de la disponibilidad

Desde el panel de Las Vegas cancelé la reserva `7` de la habitación `201`, con entrada el 17 y salida el 19 de diciembre. La aplicación mostró «Reserva 7 cancelada.». La fila siguió visible con estado `cancelled` y desapareció su botón de cancelación.

Después repetí la búsqueda pública del 17 al 19 de diciembre. La habitación `201` volvió a aparecer y, al pulsar «Reservar», el formulario mostró **120,00 €** por las dos noches. Para esas fechas, las reservas `5` y `7` ya estaban canceladas. La reserva `4` terminaba el día 17 y la `8` empezaba el 19, de modo que ninguna ocupaba las noches que acababan de quedar libres.

### Cierre de sesión

Añadí `destroy()` a `LoginController` y registré `POST /logout` con el nombre `logout` y el middleware `auth`. El método llama a `Auth::logout()`, invalida la sesión, regenera el token CSRF y redirige al formulario de acceso. Comprobé la ruta con `sail artisan route:list --path=logout` y añadí al panel el formulario «Cerrar sesión» con `@csrf`.

Probé el botón desde la cuenta de Las Vegas y volví a `/login`. Después escribí directamente `/panel/reservas` en la misma ventana. La aplicación volvió a pedirme las credenciales, lo que confirmó que la sesión anterior ya no daba acceso al panel.

La descripción del panel y las comprobaciones realizadas desde el navegador se recogen en [Panel de recepción](07_PANEL_DE_RECEPCION.md).

## Prueba automática de cancelación entre establecimientos

### Comprobación de la base de datos de pruebas

La prueba con dos sesiones había demostrado que la cuenta del segundo hostal veía su listado vacío. Quedaba por comprobar qué ocurría si el controlador de cancelación recibía el ID de una reserva de otro establecimiento. Para verificar también el estado final de esa reserva en MariaDB, preparé una prueba de funcionalidad de Laravel.

Primero revisé la configuración. En `.env`, la aplicación utilizaba `DB_CONNECTION=mariadb` y `DB_DATABASE=laravel`. No había un archivo `.env.testing`, pero `phpunit.xml` definía `DB_DATABASE` con el valor `testing`.

Antes de preparar los datos, creé `tests/Feature/ConexionDePruebasTest.php`. Desde la propia prueba ejecuté `SELECT DATABASE() AS nombre` y comprobé que MariaDB devolvía `testing`. La ejecución terminó con una prueba superada y una comprobación. Así confirmé qué base de datos estaba abierta durante los tests.

### Preparación del caso y primera ejecución

Creé `tests/Feature/CancelacionReservaTest.php` y apliqué `RefreshDatabase` en la clase. Dentro del método de prueba preparé dos establecimientos, «Hostal A» y «Hostal B». Utilicé los identificadores devueltos por `insertGetId()` para construir las relaciones sin depender de los IDs de la base de desarrollo.

Con `User::factory()` creé una cuenta `staff` vinculada al hostal A. Para el hostal B creé un tipo de habitación Doble con capacidad para dos personas, la habitación `201` y una reserva asociada a un huésped de prueba. Dejé la reserva en estado `confirmed`, con entrada el 17, salida el 19 de diciembre de 2026 y un importe de `120.00`.

La primera ejecución se detuvo al intentar insertar el hostal A. Había incluido únicamente `name` y `slug`, y MariaDB devolvió el error `1364` porque `establishments.phone` no tenía valor por defecto. El resultado fue `1 failed (0 assertions)`: el fallo ocurrió al preparar los datos, antes de enviar la petición de cancelación. Completé ambos establecimientos con teléfono, dirección, ciudad y código postal, y repetí la prueba.

### Petición de cancelación y resultado

Con `actingAs($recepcionHostalA)` ejecuté la petición como la cuenta del hostal A. Envié un `PATCH` a `panel.reservas.cancelar` con el ID de la reserva confirmada del hostal B. Comprobé el resultado en tres puntos:

| Comprobación | Resultado |
|---|---|
| Destino después de la petición | La aplicación redirigió a `panel.reservas.index`. |
| Mensaje de sesión | La clave `aviso` contenía «No se ha podido cancelar la reserva.». |
| Estado guardado en MariaDB | `assertDatabaseHas()` encontró la reserva del hostal B con el mismo ID y estado `confirmed`. |

Ejecuté la prueba desde `aplicacion/`:

```bash
sail artisan test tests/Feature/CancelacionReservaTest.php
```

El resultado final fue `PASS`, con **1 prueba superada y 4 comprobaciones**. La consulta final a `reservations` confirmó que el intento desde la cuenta del hostal A dejó intacta la reserva del hostal B.

## Corrección de reservas con noches sin tarifa

Detecté el problema al buscar la habitación `201` del Hotel Restaurante Las Vegas con entrada el `2026-12-30` y salida el `2027-01-02`. La estancia incluía tres noches y la tarifa de 2026 solo cubría las dos de diciembre. La habitación aparecía en la búsqueda porque estaba libre, pero al abrir el formulario fallaba el cálculo del precio de la noche del `2027-01-01`.

Actualicé la búsqueda para que, después de comprobar el estado de la habitación y los solapamientos, use `ReservationPriceCalculator` para comprobar el precio de la estancia completa. El calculador lanza `DomainException` cuando una noche carece de tarifa o tiene varias tarifas aplicables. También gestioné esa excepción al abrir el formulario y al confirmar la reserva.

### Comprobación manual

| Prueba | Resultado observado |
|---|---|
| Buscar la habitación `201` del `2026-12-30` al `2027-01-02` | La búsqueda indicó que no había habitaciones disponibles. |
| Abrir directamente el formulario de la `201` con esas fechas | Volví a disponibilidad con las fechas solicitadas y el aviso «No se puede calcular el precio de esta habitación para las fechas seleccionadas». |
| Abrir el formulario para el 22–24 de diciembre, cambiar las fechas enviadas al 30 de diciembre–2 de enero y confirmar | Volví a disponibilidad con el mismo aviso. En Tinker comprobé que había cero huéspedes con el correo de prueba y cero reservas de la `201` para esas fechas. |

La prueba del formulario me permitió comprobar que el servidor vuelve a calcular el precio al confirmar la reserva. Si ese cálculo falla después de insertar al huésped, la transacción revierte su alta.

Tras la corrección, Pint verificó los 48 archivos y las cuatro pruebas automáticas existentes pasaron con siete aserciones. El caso concreto de la noche sin tarifa quedó comprobado manualmente.

## Validación del formulario de reserva

Añadí mensajes de validación en español en `ReservaController::store()`. En `reservas/create.blade.php` utilicé `@error` para mostrar el mensaje junto al campo que necesita corrección y `old()` para recuperar el nombre, los apellidos, el correo y el teléfono tras un envío rechazado.

Los errores de entrada y salida se muestran bajo el precio, con un enlace para corregir las fechas en la búsqueda. El resumen y los campos ocultos conservan las fechas originales de la estancia con las que se calculó el importe mostrado.

### Pruebas desde el navegador

| Prueba | Resultado observado |
|---|---|
| Añadí temporalmente `novalidate` al formulario desde el inspector y envié `correo-sin-arroba` como correo. | Apareció «Introduce un correo electrónico válido.» junto al campo. Los cuatro datos del huésped conservaron sus valores, incluido el correo para poder corregirlo. |
| Corregí el correo y cambié el valor del campo oculto `salida` para que coincidiera con `entrada`. | Bajo el precio aparecieron «La salida debe ser posterior a la entrada.» y el enlace «Corregir las fechas en la búsqueda». El resumen mantuvo las fechas originales y el formulario conservó los datos del huésped. |

## Rechazo de reservas con entrada en el pasado

Añadí la regla `after_or_equal:today` al campo `entrada` en `DisponibilidadController::index()`, `ReservaController::create()` y `ReservaController::store()`. La aplicación permite elegir hoy como fecha de entrada y exige que la salida sea posterior. Al confirmar, vuelve a validar la entrada antes de iniciar la transacción.

### Pruebas desde el navegador

| Prueba | Resultado observado |
|---|---|
| Buscar con entrada ayer y salida mañana. | La búsqueda mostró «La fecha de entrada debe ser hoy o posterior.». |
| Cambiar la entrada a hoy y mantener la salida de mañana. | La búsqueda aceptó las fechas y mostró el resultado de disponibilidad. |
| Abrir en una pestaña nueva el enlace de la habitación 201 con entrada el 02/12/2026 y salida el 04/12/2026. | Volví a disponibilidad con las dos fechas en los campos y el aviso de entrada pasada. |
| Abrir un formulario para fechas futuras, completar los datos del huésped y cambiar solo la entrada oculta al 02/12/2026 antes de confirmar. | El formulario mostró el aviso debajo del precio y conservó los datos del huésped. |

## 4 de diciembre de 2026 · Acceso a la búsqueda desde la portada

Cambié la ruta `/` en `routes/web.php` para que redirija a la ruta nombrada `disponibilidad`. Al abrir `http://localhost/` en el navegador, comprobé que la dirección cambiaba a `/disponibilidad` y aparecía el formulario de búsqueda con los campos Entrada y Salida.

Actualicé la prueba de la portada en `tests/Feature/ExampleTest.php`. La prueba anterior esperaba un estado `200` al solicitar `/`. Ahora utiliza `assertRedirectToRoute('disponibilidad')` para comprobar la redirección y su destino. Ejecuté la prueba con `sail artisan test tests/Feature/ExampleTest.php` y pasó con dos aserciones.

## Datos del huésped en el panel de recepción

Amplié la consulta del método `index()` de `Panel\ReservaController` para enlazar `reservations.guest_id` con `guests.id` y recuperar el nombre, los apellidos, el teléfono y el correo de la persona que hizo cada reserva. Mantuve el filtro por `rooms.establishment_id` para que cada cuenta de recepción siga viendo únicamente las reservas de su establecimiento.

En `panel/reservas/index.blade.php` añadí las columnas «Huésped» y «Contacto» entre «Habitación» y «Entrada». La primera muestra el nombre completo y la segunda presenta el teléfono y el correo en dos líneas. Como la tabla pasó de siete a nueve columnas, cambié el `colspan` del mensaje de listado vacío a `9`.

### Pruebas desde el navegador

| Prueba | Resultado observado |
|---|---|
| Abrí `/panel/reservas` con la cuenta de recepción del Hotel Restaurante Las Vegas. | Cada reserva mostraba el nombre completo del huésped, su teléfono y su correo en las columnas correspondientes. |
| Accedí con la cuenta de recepción del Hostal de prueba, que no tenía reservas. | La tabla mostró «Todavía no hay reservas en este establecimiento.» en una fila que ocupaba las nueve columnas. No aparecieron datos de huéspedes de Las Vegas. |

## 7 de diciembre de 2026 · Restricción de fechas en las reservas

Desde Tinker consulté la definición de `reservations` con `SHOW CREATE TABLE`. Las columnas `check_in` y `check_out` eran obligatorias, pero faltaba una restricción que exigiera una salida posterior a la entrada. Antes de modificar la tabla, conté las reservas con `check_out <= check_in`. El resultado fue `0`, así que todas las reservas existentes cumplían la regla.

Creé la migración `2026_12_07_181713_add_check_out_after_check_in_to_reservations_table`. En `up()` añadí la restricción `chk_reservations_dates` con la condición `CHECK (check_out > check_in)`. En `down()` indiqué cómo retirarla. Revisé el SQL con `sail artisan migrate --pretend` y apliqué la migración con `sail artisan migrate`.

Para comprobar la restricción directamente en MariaDB, abrí una transacción desde Tinker e intenté asignar a `check_out` el valor de `check_in` en la reserva `4`. MariaDB rechazó la actualización con el error `4025` e identificó `chk_reservations_dates` como la restricción incumplida. La reserva conservó sus fechas originales.

## Datos de contacto por reserva

Al revisar el flujo de reserva, comprobé que el formulario web crea una ficha en `guests` por cada reserva, aunque se repita el correo. En el diseño inicial había previsto reutilizar la ficha cuando volviera la misma persona.

Decidí mantener el comportamiento actual para el MVP. Dos personas pueden compartir un correo y un huésped puede facilitar un teléfono distinto en su siguiente estancia. Con una ficha por reserva, recepción puede consultar los datos que se indicaron para cada estancia.

Actualicé el apartado «Huéspedes y reservas» de `02_BASE_DE_DATOS.md` para recoger esta decisión. El código y el esquema ya permiten este comportamiento.

## Comprobación de disponibilidad al abrir un enlace de reserva

Reproduje el fallo con la reserva `4`, confirmada para la habitación `201` del Hotel Restaurante Las Vegas del 15 al 17 de diciembre. Al abrir el enlace directo para esas mismas fechas, el navegador mostraba el formulario y pedía los datos del huésped aunque la habitación ya estaba ocupada.

En `ReservaController::create()` añadí una llamada a `RoomAvailabilityService::estaDisponible()` después de validar las fechas y localizar la habitación, antes de calcular el precio. Reutilicé así la regla de disponibilidad que ya tenía el proyecto.

Repetí la prueba con el mismo enlace. Esta vez volví a la búsqueda con la entrada y la salida originales y el aviso «La habitación ya no está disponible para esas fechas.». También probé la habitación del 22 al 24 de diciembre, cuando estaba libre. El formulario se abrió y mostró un total de 120,00 € por las dos noches.

Añadí `AccesoReservaHabitacionOcupadaTest`, que crea una reserva confirmada con entrada al día siguiente de la ejecución y comprueba la redirección con las mismas fechas y el aviso de disponibilidad. La suite completa pasó con 5 pruebas y 11 comprobaciones. Actualicé el apartado 1 de `06_RESERVA_DESDE_NAVEGADOR.md` para recoger el nuevo comportamiento.

## 8 de diciembre de 2026 · Consulta de habitaciones desde el panel de recepción

Añadí un listado para que recepción pueda consultar el número, el tipo y el estado de las habitaciones de su establecimiento. Hasta este momento, el panel permitía consultar y cancelar reservas. Para ver una habitación, el personal dependía de que apareciera asociada a alguna reserva.

Creé `Panel\HabitacionController` y definí el método `index()`. La consulta parte de `rooms` y enlaza `rooms.room_type_id` con `room_types.id` para recuperar el nombre del tipo. Tomé el `establishment_id` del usuario que ha iniciado sesión, lo utilicé para filtrar las habitaciones y ordené el resultado por número.

Registré `GET /panel/habitaciones` con el nombre `panel.habitaciones.index`. Con `sail artisan route:list --path=panel/habitaciones -v` comprobé que la ruta apunta a `HabitacionController@index` y tiene aplicado el middleware `auth`.

Creé la vista `panel/habitaciones/index.blade.php` con las columnas «Número», «Tipo» y «Estado». Utilicé `@forelse` para mostrar una fila por habitación y presentar un mensaje cuando el establecimiento no tiene habitaciones registradas. Añadí enlaces entre los listados de reservas y habitaciones y coloqué el botón «Cerrar sesión» también en la nueva pantalla.

### Comprobaciones desde el navegador

| Prueba | Resultado observado |
|---|---|
| Abrí el listado con la cuenta de recepción del Hotel Restaurante Las Vegas. | Apareció la habitación `201`, de tipo «Doble» y en estado «Activa». |
| Abrí el mismo listado con la cuenta del Hostal de prueba. | Apareció «Todavía no hay habitaciones en este establecimiento.». La habitación `201` de Las Vegas quedó fuera del listado. |
| Desde habitaciones pulsé «Ver reservas» y después «Ver habitaciones». | Volví al listado del mismo establecimiento sin escribir las direcciones a mano. |
| Pulsé «Cerrar sesión» desde habitaciones y volví a abrir `/panel/habitaciones`. | Laravel me redirigió al inicio de sesión. |

### Cambio de estado de una habitación desde recepción

Añadí al panel la posibilidad de poner una habitación en mantenimiento y volver a activarla. Decidí permitir el paso a mantenimiento aunque la habitación tenga reservas en curso o futuras. Así, recepción puede registrar una avería en cuanto la detecta. La aplicación bloquea las nuevas reservas y avisa al personal para que revise las estancias afectadas. El establecimiento decide cómo gestionarlas.

En `Panel\HabitacionController::index()` añadí `rooms.id` a la consulta para que cada fila del listado pudiera identificar la habitación que se quiere actualizar. Registré la ruta `PATCH /panel/habitaciones/{habitacionId}/estado`, protegida por `auth`, y la asocié al método `actualizarEstado()`.

En el controlador limité los valores admitidos a `active` y `maintenance`. Para localizar y actualizar la habitación utilicé tanto su identificador como el `establishment_id` de la cuenta autenticada. Al guardar el estado `maintenance`, el controlador comprueba si esa habitación tiene alguna reserva `pending` o `confirmed` con salida posterior al día actual. Si encuentra alguna, añade un aviso a la confirmación del cambio.

En la vista añadí la columna «Acciones». Cada fila muestra «Poner en mantenimiento» cuando la habitación está activa y «Volver a activar» cuando está en mantenimiento. Durante la primera prueba observé que la confirmación y el aviso aparecían dos veces. Localicé los bloques duplicados en Blade y eliminé la copia.

### Comprobaciones con la habitación 201

| Prueba | Resultado observado |
|---|---|
| Puse la habitación `201` en mantenimiento desde el panel de Las Vegas. | El estado cambió a «En mantenimiento», el botón pasó a «Volver a activar» y apareció el aviso de reservas en curso o futuras. |
| Busqué una estancia del 22 al 24 de diciembre de 2026 con la `201` en mantenimiento. | La búsqueda mostró «No hay habitaciones disponibles para estas fechas.». |
| Volví a activar la `201` y repetí la búsqueda con las mismas fechas. | La habitación volvió a aparecer entre las disponibles. |
| Revisé en el panel las reservas `4` y `8` después de ambos cambios de estado. | Las dos conservaron el estado `confirmed`. |

Elegí el mismo intervalo para ambas búsquedas porque tenía tarifa y ninguna reserva coincidía con esas fechas. Así pude comprobar el efecto del cambio de estado de la habitación sobre la disponibilidad.

### Prueba automática del cambio de estado entre establecimientos

Añadí `CambioEstadoHabitacionTest` para comprobar que una cuenta de recepción solo puede cambiar el estado de las habitaciones de su establecimiento. En la base de datos de pruebas creé dos hostales, una cuenta de recepción del Hostal A y una habitación activa del Hostal B.

Con la cuenta del Hostal A envié una petición `PATCH` para poner en mantenimiento la habitación del Hostal B. Comprobé que Laravel respondió con `404` y que la habitación conservó el estado `active` en la base de datos.

La prueba individual pasó con dos aserciones. Después ejecuté la suite completa con `sail artisan test` y todas las pruebas pasaron.

### Prueba automática de confirmación de una reserva de dos noches

Añadí `ReservaDesdeNavegadorTest` para comprobar que el precio calculado al abrir el formulario coincide con el importe guardado al confirmar la reserva. Preparé una habitación doble activa y una tarifa de 60,00 € por noche. Fijé la entrada en el día siguiente a la ejecución y la salida dos días después. La tarifa cubre las noches de la estancia hasta la víspera de la salida.

La prueba abrió el formulario y comprobó que la vista recibió un total de 120,00 €. Después envió los datos del huésped y verificó que Laravel creó su ficha y guardó una reserva asociada a esa persona y a la habitación elegida, con las fechas solicitadas, el estado `confirmed` y el mismo importe. También comprobó la redirección a la búsqueda y que el mensaje de confirmación incluía el número de la reserva guardada.

La prueba individual pasó con 9 comprobaciones. Después ejecuté la suite completa con `sail artisan test` y todas las pruebas pasaron.

## 9 de diciembre de 2026 · Maquetación de la consulta de disponibilidad

Maqueté `/disponibilidad` tomando como referencia la guía de estilos de HostalManager y las pantallas móviles de búsqueda y resultados. Reuní ambas en una sola vista para que el huésped pueda elegir las fechas, consultar las habitaciones y pasar a la reserva desde el teléfono.

Instalé Bootstrap 5.3.9 mediante npm y creé `resources/css/hostalmanager.css`. Registré la hoja en Vite, la compilé con `sail npm run build` y comprobé en el navegador que la vista Blade la cargaba. Trasladé a esa hoja el Azul Hostal de los botones para poder reutilizarlo en las siguientes vistas.

Organicé las fechas en una columna para móvil y en dos columnas a partir de 768 px. Presenté cada habitación en una tarjeta con el enlace «Reservar» y añadí las fechas consultadas sobre los resultados. También diferencié los errores de validación, las búsquedas sin habitaciones y los mensajes de reserva.

Durante la maquetación detecté que el fondo de la página seguía apareciendo blanco. Consulté el estilo calculado en el navegador y comprobé que el fondo de `<main>` era transparente. Al revisar el CSS encontré que la regla había quedado dentro de `.btn-primary` por la posición de una llave. Corregí el bloque y, en la versión final, apliqué el fondo a la página completa para que también cubriera los márgenes en escritorio.

Comprobé la distribución a 320 y 390 px y revisé la adaptación a 1024 px. Verifiqué que las fechas se conservaban al buscar y que el enlace «Reservar» abría el formulario de la habitación elegida con la entrada y la salida correspondientes.

## Maquetación del formulario de reserva

Maqueté la pantalla que se abre al pulsar «Reservar» desde la consulta de disponibilidad. Tomé como referencia la maqueta móvil «Tus datos» y reutilicé Bootstrap y la hoja de estilos compartida de HostalManager. Organicé la vista en tres partes: datos del huésped, resumen de la estancia y confirmación.

Al revisar la tarjeta de la habitación 201, observé que las fechas en formato `2026-12-24` resultaban menos naturales de leer. Cambié su presentación a `24/12/2026`, igual que en los resultados de disponibilidad. El formulario sigue enviando las fechas en formato `Y-m-d` para su validación en Laravel.

También ajusté el enlace «Volver a la búsqueda», que visualmente quedaba desconectado del botón de confirmación. Apliqué el estilo secundario de la guía, con fondo blanco, borde y texto en Azul Hostal. Comprobé en el navegador que ambas acciones se distinguen y que el resumen muestra las fechas en formato día/mes/año.

Quedo comprobada también la validación del correo electrónico. Desactivé temporalmente la validación del navegador y envié el formulario con `correo-sin-arroba`. Laravel devolvió el formulario con el campo marcado en rojo y el mensaje de error debajo. También ejecuté `ReservaDesdeNavegadorTest` y pasó la prueba de confirmación de una reserva de dos noches.

### Maquetación y comprobación del acceso de recepción

Adapté la vista de acceso de recepción a móvil con Bootstrap. Agrupé el correo electrónico, la contraseña y el botón «Iniciar sesión» en una tarjeta. Reutilicé el botón Azul Hostal de la hoja de estilos compartida. En pantallas grandes, la tarjeta queda centrada y conserva los campos en vertical.

Probé el formulario a 390 px con una contraseña incorrecta. El aviso apareció encima de los campos, el correo se conservó y la contraseña quedó vacía. Después accedí con una cuenta válida y comprobé la redirección a `/panel/reservas`.

### Maquetación del panel de reservas de recepción

Sustituí la tabla de nueve columnas por una tarjeta por reserva para que recepción pueda consultar el nombre del huésped, la habitación y las fechas desde el móvil sin desplazarse hacia los lados. Comprobé que a 390 px las tarjetas se muestran en una columna y que a 1024 px se distribuyen en dos.

Desde el panel cancelé una reserva de prueba confirmada. Comprobé que apareció el mensaje de confirmación y que la tarjeta de esa misma reserva pasó a mostrar «Cancelada» y dejó de ofrecer el botón de cancelación.

### Maquetación del panel de habitaciones

Sustituí la tabla de habitaciones por tarjetas para que recepción pueda consultar desde el móvil el número, el tipo y el estado operativo de cada habitación. Mantuve la misma cabecera y distribución que en el panel de reservas para que ambas pantallas resulten familiares.

Comprobé la vista a 390 px con una habitación de prueba. Al pulsar «Poner en mantenimiento», apareció la confirmación y la tarjeta mostró «En mantenimiento» y «Volver a activar». Después volví a activar la misma habitación y comprobé que recuperaba su estado inicial y la acción «Poner en mantenimiento».

## 9 de diciembre de 2026 · Comprobación de la base de datos de pruebas

Antes de volver a ejecutar los tests que usan `RefreshDatabase`, quise comprobar que las habitaciones y reservas de desarrollo quedaban fuera de las pruebas. Revisé `phpunit.xml` y vi que `DB_DATABASE` tenía el valor `testing`.

Para verificarlo, ejecuté por separado `ConexionDePruebasTest`. Este test consulta `SELECT DATABASE()` y pasó con una aserción, lo que confirmó que MariaDB había abierto `testing`. Después repetí la consulta desde Tinker y obtuve `laravel`. Así comprobé que las pruebas y el desarrollo utilizaban bases distintas.

Localicé cuatro clases de prueba que usan `RefreshDatabase`. Queda pendiente añadir y probar una comprobación que detenga esas pruebas si la base activa es distinta de `testing`, antes de que Laravel pueda reconstruir las tablas.

## 10 de diciembre de 2026 · Nombre e idioma de HostalManager

Configuré `HostalManager` como nombre de la aplicación y `es` como idioma principal. Mantuve `en` como idioma de respaldo para los mensajes que carezcan de traducción al español.

Actualicé `.env` para aplicar la configuración en mi entorno local y `.env.example` para que las nuevas instalaciones partan de los mismos valores. Desde Laravel Tinker comprobé que la aplicación cargaba `HostalManager`, `es` y `en`, respectivamente.

## 10 de diciembre de 2026 · Revisión de dependencias y actualización de Symfony

Revisé las dependencias de Composer y moví Laravel Tinker a `require-dev`, ya que lo utilizo para hacer comprobaciones desde la terminal durante el desarrollo. Verifiqué que `composer.lock` lo recoge en `packages-dev` y conserva la versión `3.2.0`.

La auditoría de Composer detectó cinco avisos de seguridad en tres componentes de Symfony. Primero simulé la actualización y comprobé que `http-kernel` también necesitaba una versión más reciente de `http-foundation`. Actualicé ambos a `8.1.13`, y `mailer` y `routing` a `8.1.12`.

Tras aplicar los parches, Composer dejó de mostrar avisos de seguridad. Ejecuté la suite completa con `sail artisan test` y pasaron los 7 tests con 22 aserciones.

## Versión mínima de PHP y actualización de Carbon

Comprobé que el contenedor de Sail ejecutaba PHP `8.5.13` y cumplía los requisitos de `composer.lock`. Al revisar si la instalación también funcionaría con PHP `8.3.0`, descubrí que 17 componentes de Symfony exigían PHP `8.4.1` como mínimo. Cambié el requisito de `composer.json` de `^8.3` a `^8.4.1` y sincronicé `composer.lock`.

Durante la comprobación, Composer informó de dos avisos de seguridad en `nesbot/carbon`. Simulé la actualización y comprobé que bastaba con pasar de `3.15.1` a `3.15.2`. Apliqué el parche, la auditoría terminó sin avisos de seguridad conocidos y ejecuté la suite completa en Sail.

## Reserva con teclado y enlaces de documentación

Completé el flujo de reserva con el teclado, desde la búsqueda de disponibilidad hasta la confirmación. Probé dos formas de introducir las fechas de entrada y salida: escribir los valores numéricos y abrir el calendario con `Enter` para seleccionar el día con las flechas.

Actualicé el README principal para describir el diseño adaptable de la interfaz y su enfoque mobile first. Retiré la mención a WCAG AA porque la prueba realizada cubre la navegación con teclado en el flujo de reserva y la conformidad AA requiere una evaluación más amplia.

Añadí al índice el documento `08_INTERFAZ_MAQUETACION.md` con su descripción y enlacé el README principal desde `aplicacion/README.md`.

## 11 de diciembre de 2026 · Limitación de solicitudes de reserva

Revisé el funcionamiento del formulario de reserva y detecté que un visitante podía enviar solicitudes de forma ilimitada. Para reducir el riesgo de envíos automatizados y repetitivos, incorporé el middleware `throttle` de Laravel a la ruta `reservas.store`.

Establecí un límite de cinco solicitudes por minuto y dirección IP para visitantes sin autenticar, utilizando el prefijo `reservas` para identificar su contador.

Comprobé mediante `sail artisan route:list` que el middleware estaba asociado correctamente a la ruta POST del formulario.

### Prueba automática del límite de solicitudes

Creé `LimiteIntentosReservaTest.php` para comprobar el comportamiento del middleware. Simulé seis envíos consecutivos con los datos del formulario vacíos para evitar la creación de reservas.

Los cinco primeros intentos devolvieron un código HTTP `422` al incumplir las reglas de validación. El sexto devolvió un código HTTP `429` al superar el límite establecido.

La prueba individual superó las seis aserciones. Posteriormente ejecuté la suite completa y obtuve 8 pruebas superadas y 28 aserciones.

## Integración de Cloudflare Turnstile

Después de limitar la frecuencia de envío del formulario de reserva, estudié distintas alternativas para reducir las reservas automatizadas. Valoré la incorporación de un campo trampa y finalmente elegí Cloudflare Turnstile por su facilidad de integración y su reducido impacto en la experiencia del huésped.

### Configuración e integración

Añadí las variables de entorno correspondientes a las claves pública y privada y centralicé su configuración en `config/services.php`.

Incorporé el componente de verificación en el formulario de reserva, respetando la maquetación existente y utilizando un ancho flexible para adaptarlo a dispositivos móviles.

Creé `TurnstileService` para gestionar la comunicación con la API externa mediante el cliente HTTP de Laravel. Inyecté este servicio en los métodos `create()` y `store()` de `ReservaController`.

Situé la verificación antes de iniciar la transacción de base de datos para evitar mantenerla abierta mientras se espera la respuesta de Cloudflare.

### Gestión de errores y demostración local

Implementé la gestión de errores de conexión y establecí un tiempo máximo de espera de cinco segundos. Cuando la verificación falla, el huésped recibe un mensaje y conserva los datos introducidos.

Pensando en la defensa del proyecto, añadí la variable `TURNSTILE_ENABLED` para permitir la ejecución sin conexión a Internet en los entornos local y de pruebas. En el resto de entornos, la verificación permanece obligatoria.

### Comprobaciones realizadas

Utilicé las claves oficiales de prueba de Cloudflare para comprobar los siguientes escenarios:

- Reserva completada con una verificación satisfactoria.
- Reserva rechazada por el servidor pese a mostrar una verificación satisfactoria en el navegador.
- Fallo de conexión con Cloudflare mediante una prueba automática.
- Reserva completada en el entorno local sin conexión a Internet y con Turnstile desactivado.

Adapté `ReservaDesdeNavegadorTest` para simular las respuestas de Cloudflare mediante `Http::fake()` y añadí una prueba específica para los errores de conexión.

Las dos pruebas de reserva superaron 16 aserciones. Finalmente, ejecuté la suite completa con `sail artisan test` y obtuve 9 pruebas superadas y 35 aserciones.

## 12 de diciembre de 2026 · Confirmación de reservas por correo electrónico

Modifiqué el flujo de reserva pública para que el envío del formulario cree una solicitud `pending`. La habitación queda bloqueada durante diez minutos y el precio calculado se conserva en `total_price`. Añadí `confirmation_expires_at` para guardar el plazo asignado a cada solicitud y `confirmed_at` para registrar cuándo la confirmó el huésped.

### Confirmación y caducidad

Configuré Mailpit en Docker Sail y comprobé el recorrido completo con la reserva n.º 17. Envié el formulario, abrí el correo en la bandeja local y comprobé que el número de reserva, la habitación, las fechas y el precio coincidían. El enlace temporal firmado abrió el resumen. Al pulsar «Confirmar reserva», la solicitud pasó a `confirmed`.

Mantuve los tres estados de la base de datos. Una solicitud `pending` deja de bloquear la habitación en el instante en que vence `confirmation_expires_at`. Recepción la ve como «Caducada» y la habitación vuelve a estar disponible sin ejecutar una tarea periódica. Cuando una búsqueda queda sin resultados, la aplicación indica cuándo volver a consultar si la caducidad de una solicitud podría liberar una habitación con tarifa para toda la estancia.

### Incidencias y pruebas

Distinguí dos situaciones al enviar el correo. Si se pierde la respuesta del servidor, la solicitud conserva su plazo original porque el enlace podría haber llegado. Si el servidor rechaza expresamente el envío con un código SMTP 5xx, la aplicación cancela la solicitud si todavía está pendiente. Verifiqué con un rechazo 550 simulado que la habitación queda disponible de inmediato.

Probé también situaciones en las que el tiempo cambia lo que puede hacer el usuario: una segunda confirmación conserva la hora de la primera, un enlace abierto antes de caducar se rechaza si el huésped pulsa el botón fuera de plazo, y recepción no puede cancelar una solicitud caducada desde una pestaña antigua. Comprobé que esa solicitud también deja de provocar el aviso al pasar la habitación a mantenimiento.

Ejecuté `sail artisan test` sobre la base de datos de pruebas. Resultado final: **24 pruebas superadas y 105 aserciones**.

## 14 de diciembre de 2026 · Ocupación de las reservas, filtrado por capacidad y mejora de la experiencia de usuario

Comencé a trabajar en las mejoras previstas para el MVP de HostalManager, dando prioridad a las funcionalidades relacionadas con las reservas y recepción, la experiencia de usuario y las mejoras técnicas.

La primera ampliación consistió en incorporar el número de huéspedes al recorrido de reserva. Hasta este momento, la aplicación conocía la capacidad máxima de cada tipo de habitación mediante `room_types.capacity`, pero no registraba cuántas personas iban a alojarse en cada estancia.

Decidí mantener un único titular por reserva y registrar el número total de huéspedes, incluido el titular. Dejé para una versión posterior el registro individual de los acompañantes, que estudiaré conjuntamente con los partes de entrada de viajeros y la posible integración con SES.HOSPEDAJES.

También mantuve el sistema de tarifas por habitación y noche, independientemente de la ocupación solicitada.

### Ampliación de la base de datos

Creé la migración `2026_12_14_182315_add_guest_count_to_reservations_table.php` para incorporar la columna `guest_count` a la tabla `reservations`.

Como ya existían reservas de prueba, necesitaba modificar la estructura sin perder los registros anteriores. Primero añadí la columna permitiendo temporalmente valores nulos, asigné un huésped a las reservas existentes y después convertí el campo en obligatorio, sin establecer un valor predeterminado permanente.

Añadí también la restricción `chk_reservations_guest_count` para impedir que MariaDB admita reservas con una ocupación inferior a un huésped.

Ejecuté la migración mediante `sail artisan migrate` y comprobé desde Laravel Tinker que las 16 reservas existentes, con identificadores comprendidos entre el 4 y el 19, conservaban sus registros y tenían `guest_count = 1`.

Para verificar la restricción, inicié una transacción e intenté modificar la reserva n.º 4 para asignarle cero huéspedes. MariaDB rechazó la operación con el error de integridad `4025`. Finalmente, ejecuté `DB::rollBack()` para cerrar la prueba sin conservar modificaciones.

### Adaptación del servicio de reservas

Modifiqué el método `crear()` de `ReservationService` para recibir el número de huéspedes como quinto argumento obligatorio.

Amplié la consulta de la habitación mediante un `JOIN` con `room_types`, lo que permite recuperar su capacidad máxima. Aproveché esta modificación para comprobar también que la habitación y su tipo pertenecen al mismo establecimiento.

Esta comprobación responde a una observación que había documentado durante el diseño de la base de datos. Las claves foráneas existentes permiten comprobar que ambos registros existen, pero por sí solas no garantizan que pertenezcan al mismo establecimiento.

Mantuve el bloqueo mediante `lockForUpdate()` y añadí las comprobaciones de ocupación mínima y máxima antes de consultar la disponibilidad y calcular el precio. De esta forma se evitan operaciones innecesarias cuando la habitación no puede admitir al grupo solicitado.

La reserva continúa creándose en estado `pending`, con un plazo de confirmación de diez minutos y el importe calculado para toda la estancia.

### Primeras pruebas automatizadas de capacidad

Creé `CapacidadHabitacionTest.php` para comprobar las nuevas reglas de negocio.

Utilicé el método `setUp()` de PHPUnit para preparar un escenario reutilizable antes de cada prueba. El escenario incluye un establecimiento, una habitación doble con capacidad para dos personas, una tarifa de 60 € por noche y un titular de prueba.

Preparé cuatro comprobaciones iniciales:

- Reserva de una habitación doble para una persona.
- Reserva de una habitación doble para dos personas.
- Rechazo de una solicitud para tres personas.
- Rechazo de una solicitud con cero huéspedes.

Las dos reservas válidas conservaron un importe de 120 € para una estancia de dos noches. En los casos rechazados comprobé que no se hubiera insertado ninguna reserva.

Las cuatro pruebas finalizaron correctamente con ocho aserciones.

### Filtrado y priorización de habitaciones

Modifiqué `DisponibilidadController` para recibir y validar el número de huéspedes junto con las fechas de entrada y salida.

Incorporé el filtrado por capacidad directamente en la consulta realizada mediante el Query Builder de Laravel. Las habitaciones se ordenan primero por capacidad ascendente y después por número de habitación.

Con este criterio, una persona que busca alojamiento obtiene primero las habitaciones individuales y puede consultar las dobles como alternativa. Una búsqueda para dos personas excluye las individuales y prioriza las dobles frente a las habitaciones de mayor capacidad.

El filtrado se realiza antes de consultar los solapamientos y las tarifas. Esto permite reducir las comprobaciones sobre habitaciones que no pueden satisfacer la búsqueda.

También adapté el cálculo de las sugerencias de reintento. Una habitación doble bloqueada temporalmente por una solicitud pendiente no debe provocar que un grupo de tres personas reciba una recomendación de esperar a que finalice el plazo de confirmación.

### Adaptación de los formularios y conservación de la ocupación

Incorporé el campo «Huéspedes» al formulario de disponibilidad, utilizando un control numérico con un valor mínimo de uno e incrementos enteros.

Mantuve la estrategia Mobile First. En dispositivos móviles, los tres campos aparecen en una columna y, a partir de 768 píxeles, se distribuyen en una fila mediante las clases de Bootstrap.

Añadí la ocupación al resumen de la búsqueda y la capacidad máxima a las tarjetas de las habitaciones disponibles.

Modifiqué los métodos `create()` y `store()` de `ReservaController` para validar y conservar el número de huéspedes durante todo el recorrido.

Durante la revisión de los cambios detecté que había utilizado `huéspedes` con tilde en dos llamadas al método `only()`, mientras que el formulario enviaba el parámetro `huespedes`. Corregí ambas referencias para mantener la misma nomenclatura.

En el formulario de reserva incorporé la ocupación al resumen de la estancia y la conservé mediante un campo oculto. Mantuve la validación en el servidor porque los valores enviados desde el navegador pueden modificarse.

Comprobé también que el enlace «Volver a la búsqueda» recuperaba las fechas y el número de huéspedes seleccionados.

### Comprobación manual de la reserva n.º 20

Realicé una reserva para dos personas con entrada el 29 de diciembre de 2026 y salida el 31 de diciembre de 2026.

Completé el formulario y confirmé la solicitud mediante el enlace recibido en Mailpit. Después consulté el registro desde Laravel Tinker.

| Campo | Resultado |
|---|---|
| `id` | 20 |
| `guest_id` | 25 |
| `guest_count` | 2 |
| `room_id` | 1 |
| `check_in` | 2026-12-29 |
| `check_out` | 2026-12-31 |
| `status` | confirmed |
| `total_price` | 120.00 |
| `confirmed_at` | 2026-12-14 21:19:06 UTC |

La comprobación permitió verificar que el número de huéspedes se conserva después de confirmar la reserva y que el importe continúa correspondiendo a dos noches a 60 € por habitación.

### Comprobación de las zonas horarias

Al consultar la reserva desde Tinker observé que la hora de confirmación almacenada era una hora anterior a la hora local española.

Comprobé la configuración de Laravel mediante `config('app.timezone')` y obtuve `UTC`. También comparé la hora devuelta por `now()` con la obtenida mediante `now()->timezone('Europe/Madrid')`.

En MariaDB consulté `NOW()`, `UTC_TIMESTAMP()` y `@@session.time_zone`. Las dos primeras funciones devolvieron la misma hora y la zona horaria de la sesión estaba configurada como `SYSTEM`.

Decidí mantener el almacenamiento de los instantes temporales en UTC y aplicar la conversión al horario local del establecimiento al presentar la información al usuario.

Durante esta revisión identifiqué una posible incidencia relacionada con la validación de la fecha mínima de entrada. Cerca de la medianoche, el día actual en UTC puede ser diferente al calendario local del establecimiento.

Anoté como mejora pendiente la revisión de las validaciones de fechas, la configuración explícita de la zona horaria de MariaDB y la incorporación de pruebas específicas para los cambios de día y de horario.

### Rediseño del correo electrónico de confirmación

Amplié el contenido de `ConfirmacionReservaMail` para que el titular pueda revisar los datos de su estancia directamente desde el correo electrónico.

Aproveché la consulta que recuperaba la fecha de caducidad para obtener también la habitación, las fechas, la ocupación y el precio total almacenado en la reserva. De esta forma pude incluir toda la información necesaria sin realizar una consulta adicional.

Adapté el constructor del correo para recibir el objeto con los datos recuperados mediante el Query Builder.

Rediseñé la plantilla `confirmacion-reserva.blade.php` siguiendo la identidad visual de HostalManager. Incorporé una tarjeta central, el nombre del establecimiento, un resumen de la estancia, el precio destacado, las instrucciones de confirmación y un botón con el color corporativo `#1E3A5F`.

Utilicé tablas de maquetación y estilos CSS en línea para favorecer la compatibilidad con los clientes de correo electrónico, manteniendo la plantilla independiente de Bootstrap y Vite.

Comprobé el resultado desde Mailpit y verifiqué nuevamente el recorrido de confirmación.

### Mejora de la pantalla de confirmación y de los enlaces caducados

Modifiqué `ConfirmacionReservaController` para recuperar el número de huéspedes registrado en la reserva y mostrarlo durante la revisión de la solicitud.

Rediseñé la vista `confirmacion.blade.php` mediante componentes de Bootstrap, manteniendo la cabecera del establecimiento, el fondo claro y la presentación mediante tarjetas utilizada en el resto de la aplicación.

Incorporé etiquetas de estado, el resumen de la estancia, el precio destacado y un aviso con la hora límite de confirmación expresada en el horario peninsular español.

También revisé el comportamiento de los enlaces caducados. La aplicación ya gestionaba `InvalidSignatureException` mediante `bootstrap/app.php`, por lo que conservé el tratamiento existente y adapté la presentación de `enlace-no-valido.blade.php`.

La nueva pantalla incluye un icono de reloj mediante SVG, una explicación de las posibles causas y un botón para volver a consultar la disponibilidad. Se mantiene la respuesta HTTP 403 y se evita mostrar información privada de la reserva.

### Adaptación de las pruebas existentes y detección de una regresión

Al ejecutar la batería completa de pruebas después de incorporar la ocupación, obtuve inicialmente 16 pruebas fallidas y 12 superadas.

Agrupé las incidencias en tres causas:

| Causa | Pruebas afectadas |
|---|---:|
| Inserciones de reservas de prueba sin el nuevo campo obligatorio `guest_count`. | 12 |
| Llamadas a `ReservationService::crear()` sin el quinto argumento. | 3 |
| Pérdida del parámetro `huespedes` en una redirección después de un fallo de correo. | 1 |

Actualicé los datos de preparación de las pruebas, las llamadas al servicio y los parámetros utilizados en las consultas de disponibilidad.

La prueba que simulaba una pérdida de conexión con el servidor de correo permitió detectar una regresión en `ReservaController`. Cuando no se podía verificar el resultado del envío, la redirección conservaba las fechas de la estancia, pero perdía el número de huéspedes.

Corregí la redirección para conservar los tres parámetros originales. Esta incidencia permitió comprobar la utilidad de mantener pruebas automatizadas sobre situaciones excepcionales que no se producen durante el recorrido habitual de una reserva.

Después de las correcciones, ejecuté nuevamente `sail artisan test --compact` y obtuve 28 pruebas superadas y 114 aserciones en 3,31 segundos.

### Ampliación de las pruebas de disponibilidad

Añadí cuatro pruebas adicionales a `CapacidadHabitacionTest.php` para comprobar el comportamiento de la búsqueda desde el navegador:

- Exclusión de habitaciones con capacidad insuficiente.
- Admisión de habitaciones con capacidad superior a la solicitada.
- Priorización de habitaciones cuya capacidad coincide con la ocupación.
- Exclusión de sugerencias de reintento para habitaciones con capacidad insuficiente.

Para comprobar la ordenación, preparé una habitación triple con el número 101 y mantuve la habitación doble con el número 201.

Al buscar alojamiento para dos personas, la habitación 201 debía aparecer antes que la 101. Elegí estos números para comprobar que la prioridad dependía realmente de la capacidad y evitar que una ordenación exclusiva por número de habitación superase la prueba accidentalmente.

Las ocho pruebas de `CapacidadHabitacionTest` finalizaron correctamente. La ejecución posterior de la batería completa alcanzó las **32 pruebas superadas y ninguna prueba fallida**.

### Actualización de la documentación y planificación de mejoras

Actualicé la documentación técnica de la base de datos, la lógica de reservas, la consulta de disponibilidad, el proceso de reserva desde el navegador y la interfaz de usuario.

También organicé las propuestas de evolución del proyecto en el documento [Futuras mejoras de HostalManager](09_FUTURAS_MEJORAS.md), distribuido en cuatro bloques:

1. Funcionalidades de reservas y recepción.
2. Diseño y experiencia de usuario.
3. Mejoras técnicas y de seguridad.
4. Ampliaciones para versiones posteriores.

Durante la revisión de la interfaz identifiqué varias mejoras adicionales, entre ellas la unificación de los colores de los estados, la altura del campo de huéspedes, la diferenciación de los mensajes de capacidad insuficiente y el cambio del texto del botón inicial a «Solicitar reserva» para distinguirlo de la confirmación definitiva.

El siguiente objetivo es incorporar la ocupación a las tarjetas del panel de recepción y comprobar que el personal pueda consultar esta información manteniendo el aislamiento entre establecimientos.

## 15 de diciembre de 2026 · Ampliación del catálogo de habitaciones y reorganización de los seeders

Amplié los datos de demostración del Hotel Restaurante Las Vegas para poder comprobar el funcionamiento de la búsqueda con distintas capacidades, precios y varias habitaciones de un mismo tipo.

### Catálogo de habitaciones

Creé `RoomCatalogSeeder` para centralizar la carga de los tipos de habitación, las habitaciones físicas y sus tarifas.

| Tipo | Habitaciones | Capacidad | Precio por noche |
|---|---|---:|---:|
| Individual | 101, 102 y 103 | 1 | 40 € |
| Doble | 201, 202, 203 y 204 | 2 | 60 € |
| Triple | 301 y 302 | 3 | 80 € |

El catálogo dispone de nueve habitaciones y diecisiete plazas. Preparé tarifas anuales para 2026 y 2027, manteniendo el precio por habitación y noche.

### Integridad y repetición de la carga

Utilicé una transacción para evitar que un error dejase el catálogo parcialmente actualizado. También incorporé comprobaciones para conservar el estado operativo de las habitaciones existentes y detectar incompatibilidades entre tipos de habitación o periodos de tarifa.

Desde Laravel Tinker comprobé las habitaciones, sus capacidades, sus estados y las tarifas correspondientes. Después repetí la ejecución del seeder y verifiqué que se mantenían tres tipos de habitación, nueve habitaciones físicas y seis tarifas, sin generar duplicados.

### Reorganización de los seeders

Comprobé las referencias a los seeders anteriores antes de eliminar `RoomTypeSeeder`, `RoomSeeder` y `RoomRateSeeder`, cuyas funciones quedaron integradas en `RoomCatalogSeeder`.

Actualicé `DatabaseSeeder` para ejecutar la carga del establecimiento y del catálogo. Incorporé también `StaffUserSeeder` exclusivamente en el entorno local, evitando que las pruebas automatizadas soliciten una contraseña durante la preparación de sus datos.

Durante esta modificación detecté que el método `getInput()` no estaba disponible en el comando utilizado por Laravel. Resolví la incidencia simplificando la condición mediante `app()->environment('local')`.

### Verificación y documentación

Ejecuté la carga completa mediante `sail artisan db:seed` y comprobé que los tres seeders finalizaron correctamente.

Posteriormente ejecuté la batería completa de pruebas automatizadas con `sail artisan test`, obteniendo 32 pruebas superadas y 129 aserciones, sin errores.

Actualicé la documentación de [datos de prueba](03_SEEDERS.md) y el seguimiento de [futuras mejoras](09_FUTURAS_MEJORAS.md).

## 15 de diciembre de 2026 · Fotografías, servicios y descripciones individuales de las habitaciones

Amplié el modelo de datos para preparar la presentación visual de las habitaciones en los resultados de disponibilidad.

Puesto que HostalManager permite reservar habitaciones físicas concretas, decidí asociar las fotografías y los servicios a cada habitación. Dos habitaciones del mismo tipo pueden compartir capacidad y tarifa, pero presentar diferencias en su distribución, equipamiento o vistas.

### Ampliación del modelo relacional

Creé y ejecuté tres migraciones para incorporar las siguientes tablas:

| Tabla | Finalidad |
|---|---|
| `amenities` | Catálogo común de servicios y equipamiento. |
| `room_images` | Fotografías, textos alternativos y orden de presentación de cada habitación. |
| `amenity_room` | Asociación entre habitaciones y servicios mediante una relación muchos a muchos. |

En `room_images` establecí una restricción de unicidad compuesta sobre `room_id` y `position` para evitar que dos fotografías de una misma habitación ocupen la misma posición.

En `amenity_room` utilicé una clave primaria compuesta por `amenity_id` y `room_id`, evitando asignaciones duplicadas.

Definí el borrado en cascada para las fotografías y asociaciones vinculadas a una habitación. También restringí el borrado de servicios mientras permanezcan asignados a alguna habitación.

Mantuve la descripción general en `room_types.description` y aproveché el campo opcional `rooms.description` para recoger las particularidades de cada habitación física.

### Preparación de las imágenes de demostración

Generé mediante inteligencia artificial 27 imágenes destinadas exclusivamente a la demostración del proyecto, manteniendo una estética común e introduciendo diferencias entre las habitaciones.

Preparé tres fotografías por habitación:

- Vista general.
- Vista frontal del dormitorio.
- Cuarto de baño.

Las imágenes se convirtieron al formato WebP con una resolución de 750 × 500 píxeles y se organizaron en `public/images/rooms/`, utilizando una carpeta por número de habitación.

En la base de datos almacené las rutas relativas, los textos alternativos y el orden de presentación de las fotografías.

### Creación de RoomDetailsSeeder

Creé `RoomDetailsSeeder` para cargar las descripciones individuales, las fotografías y los servicios de las habitaciones, manteniendo separada esta responsabilidad de la creación del catálogo y sus tarifas.

Antes de realizar las inserciones, el seeder comprueba la existencia de las habitaciones y de los archivos de imagen correspondientes.

Agrupé las operaciones de escritura en una transacción e incorporé comprobaciones para evitar duplicados, conservar las descripciones existentes y detectar posibles conflictos entre las posiciones de las fotografías.

Posteriormente integré `RoomDetailsSeeder` en `DatabaseSeeder`, inmediatamente después de `RoomCatalogSeeder`.

### Comprobaciones realizadas

Desde Laravel Tinker comprobé los registros correspondientes al establecimiento de demostración.

| Elemento | Resultado |
|---|---:|
| Habitaciones con descripción individual | 9 |
| Fotografías | 27 |
| Servicios diferentes | 12 |
| Asociaciones entre habitaciones y servicios | 83 |

Utilicé la habitación 201 como ejemplo para comprobar las relaciones entre las nuevas tablas. Recuperé su descripción general e individual, sus tres fotografías ordenadas y los once servicios asociados mediante la tabla intermedia.

Finalmente ejecuté la carga completa de seeders y la batería de pruebas automatizadas, que finalizaron correctamente.

Actualicé la documentación de [base de datos](02_BASE_DE_DATOS.md) y [datos de prueba](03_SEEDERS.md).

Queda pendiente integrar esta información en los resultados de disponibilidad y actualizar los diagramas de la base de datos de la memoria técnica.

## 16 de diciembre de 2026 · Integración del catálogo visual de habitaciones y presentación de precios

Integré en la consulta de disponibilidad las fotografías, descripciones y servicios de las habitaciones preparados durante la jornada anterior. El objetivo era proporcionar al huésped información suficiente para comparar las habitaciones disponibles antes de iniciar una solicitud de reserva.

### Ampliación del controlador de disponibilidad

Modifiqué `DisponibilidadController` para recuperar el nombre del tipo de habitación, su descripción general y la descripción individual de cada habitación física.

Aproveché el cálculo que ya realizaba `ReservationPriceCalculator` para comprobar la existencia de tarifas válidas y conservé el importe obtenido para mostrarlo directamente en los resultados de búsqueda.

También calculé el número de noches mediante `DateTimeImmutable` y el método `diff()`. Realicé esta operación una única vez por búsqueda, puesto que todas las habitaciones comparten las fechas seleccionadas.

### Recuperación de fotografías y servicios

Para evitar realizar consultas individuales de fotografías y servicios por cada habitación disponible, recuperé los identificadores de las habitaciones que habían superado las comprobaciones de disponibilidad, capacidad y tarifas.

Mediante `whereIn()` realicé dos consultas adicionales:

- Una para recuperar las fotografías ordenadas por su posición.
- Otra para recuperar los servicios asociados mediante la tabla intermedia `amenity_room`.

Agrupé los resultados mediante `groupBy()` sobre las colecciones de Laravel y asigné a cada habitación sus imágenes y servicios correspondientes.

Esta solución permite mantener constante el número de consultas destinadas a recuperar estos recursos, independientemente de la cantidad de habitaciones disponibles.

También contemplé habitaciones sin fotografías, descripciones individuales o servicios asociados, permitiendo que puedan seguir apareciendo en los resultados.

### Rediseño de las tarjetas de habitaciones

Modifiqué la vista `disponibilidad.blade.php` y la hoja de estilos compartida `hostalmanager.css` para presentar las habitaciones mediante tarjetas adaptables.

Mantuve la estrategia Mobile First y utilicé el sistema de rejilla de Bootstrap para distribuir el contenido en tres zonas a partir de los 992 píxeles de anchura.

| Zona | Contenido | Columnas |
|---|---|---:|
| Galería | Fotografías de la habitación. | 4 |
| Información | Tipo, número, capacidad, descripciones y servicios. | 5 |
| Reserva | Precio total, noches, huéspedes y enlace de reserva. | 3 |

En dispositivos móviles, estas zonas se presentan verticalmente.

Diferencié visualmente los servicios que permiten comparar habitaciones de una misma categoría, como el balcón, las vistas a la montaña, el aire acondicionado, el escritorio y el secador de pelo.

También igualé la altura mínima del campo de huéspedes a los 44 píxeles utilizados en los campos de fecha.

### Galerías de fotografías y visor ampliado

Incorporé el componente `Carousel` de Bootstrap mediante `resources/js/app.js` y configuré su carga desde Blade utilizando Vite.

Cada habitación dispone de una galería independiente, con controles de navegación, indicadores de posición y desplazamiento táctil. Desactivé la reproducción automática para que el huésped pueda examinar las fotografías a su ritmo.

Implementé también un visor ampliado mediante el elemento HTML `<dialog>`, compartido por todas las habitaciones. JavaScript genera su contenido dinámicamente a partir de la habitación y la fotografía seleccionadas.

El visor permite:

- Abrir directamente la fotografía seleccionada.
- Recorrer las imágenes mediante botones, teclado y gestos táctiles.
- Consultar la posición actual y el número total de fotografías.
- Cerrar la ventana mediante el botón de cierre, la tecla Escape o una pulsación exterior.

Utilicé `object-fit: cover` en las tarjetas para aprovechar el espacio disponible y `object-fit: contain` en el visor ampliado para mostrar el encuadre completo de cada fotografía.

### Animaciones y accesibilidad

Incorporé transiciones de desplazamiento horizontal entre fotografías y animaciones de apertura y cierre del visor.

| Interacción | Duración |
|---|---:|
| Desplazamiento entre fotografías | 700 ms |
| Apertura del visor | 350 ms |
| Cierre del visor | 250 ms |

Durante las comprobaciones observé que las animaciones permanecían desactivadas en mi equipo. Desde la consola del navegador comprobé mediante `window.matchMedia()` que estaba habilitada la preferencia de movimiento reducido.

Verifiqué el comportamiento de las animaciones al modificar esta preferencia y mantuve la integración de `prefers-reduced-motion` en CSS y JavaScript para respetar la configuración de accesibilidad de cada dispositivo.

También incorporé textos alternativos, etiquetas accesibles para los controles, indicadores de foco y un contador de fotografías mediante `aria-live="polite"`.

### Comprobación de precios y disponibilidad

Realicé búsquedas desde el navegador para comprobar que los importes mostrados en las tarjetas coincidían con los del formulario de reserva y que se conservaban las fechas y la ocupación solicitadas.

| Entrada | Salida | Huéspedes | Resultado |
|---|---|---:|---|
| 10/01/2027 | 13/01/2027 | 2 | Doble 180 €, triple 240 €. |
| 30/12/2026 | 02/01/2027 | 2 | Cálculo correcto utilizando las tarifas de ambos años. |
| 31/12/2027 | 01/01/2028 | 2 | Estancia permitida al disponer de tarifa para la única noche ocupada. |
| 31/12/2027 | 02/01/2028 | 2 | Habitaciones excluidas por ausencia de tarifa para la noche del 1 de enero de 2028. |

Estas comprobaciones permitieron verificar que la presentación del precio respeta las reglas de negocio establecidas, incluyendo la fecha de entrada y excluyendo la fecha de salida.

### Verificación y documentación

Compilé los recursos de la interfaz mediante `sail npm run build` y comprobé el funcionamiento del catálogo en diferentes anchuras de pantalla.

Ejecuté la batería completa de pruebas automatizadas mediante `sail artisan test`, que finalizó correctamente.

Actualicé la documentación de [Consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md) e [Interfaz y maquetación](08_INTERFAZ_MAQUETACION.md).

Decidí aplazar la actualización de las capturas de pantalla hasta la fase final de documentación del proyecto, cuando la interfaz sea estable.

Con estas modificaciones quedó completado el bloque de catálogo y precios del apartado 1.2 de [Futuras mejoras](09_FUTURAS_MEJORAS.md).