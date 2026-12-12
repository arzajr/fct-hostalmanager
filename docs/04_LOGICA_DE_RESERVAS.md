# Lógica de reservas de HostalManager

HostalManager separa la solicitud de la confirmación. Al enviar el formulario público, la aplicación comprueba la disponibilidad, calcula el precio y crea una reserva `pending`. El huésped dispone de diez minutos desde la creación de la solicitud para confirmarla mediante el enlace recibido por correo.

| Servicio | Responsabilidad |
|---|---|
| `ReservationPriceCalculator` | Calcular el importe de todas las noches de la estancia. |
| `RoomAvailabilityService` | Comprobar qué reservas bloquean una habitación y cuándo podría quedar libre. |
| `ReservationService` | Crear la solicitud, confirmar una reserva vigente y cancelar una solicitud pendiente ante un rechazo permanente del correo. |

Los tres servicios se encuentran en `aplicacion/app/Services/`. La estructura de las tablas y sus restricciones se describe en [Base de datos de HostalManager](02_BASE_DE_DATOS.md).

## 1. Cálculo del precio de una estancia

`ReservationPriceCalculator::calculate()` recibe el identificador del tipo de habitación y las fechas de entrada y salida. Devuelve el importe total cuando todas las noches tienen exactamente una tarifa aplicable.

### Fechas y tarifas

- La salida debe ser posterior a la entrada. Si es igual o anterior, el método lanza una `InvalidArgumentException`.
- Se cobra desde la noche de entrada hasta la noche anterior a la salida. Una estancia del 10 al 12 de diciembre comprende las noches del 10 y del 11.
- Para cada noche se consulta `room_rates` por `room_type_id`. La tarifa debe cumplir `valid_from <= fecha` y `fecha <= valid_until`. Tanto el primer día como el último día de vigencia de la tarifa están incluidos.
- Si hay una sola tarifa aplicable, se suma su `price_per_night`. Si falta una tarifa o coinciden varias, el método lanza una `DomainException` que identifica la fecha afectada.

`ReservationService::crear()` guarda el importe en `reservations.total_price` al crear la solicitud pendiente. Cuando el huésped confirma por correo, la reserva conserva ese importe. Un cambio posterior en las tarifas tampoco modifica el total guardado.

### Casos de referencia

| Entrada | Salida | Tarifas del tipo Doble | Resultado |
|---|---|---|---|
| 10/12/2026 | 12/12/2026 | 60 € ambas noches | 120 € |
| 31/12/2026 | 01/01/2027 | 60 € el 31 de diciembre | 60 € |
| 31/12/2026 | 02/01/2027 | 60 € el 31 de diciembre y 80 € el 1 de enero | 140 € |
| 31/12/2026 | 02/01/2027 | 60 € el 31 de diciembre y ninguna tarifa el 1 de enero | Error de tarifa ausente el 01/01/2027 |
| 31/12/2026 | 01/01/2027 | Dos tarifas vigentes el 31 de diciembre | Error de tarifas múltiples el 31/12/2026 |
| 10/12/2026 | 10/12/2026 | Tarifa anual de 60 € | Error de fechas |

La tarifa de 60 € por noche procede de `RoomRateSeeder`. La tarifa de 80 € y la tarifa solapada se introdujeron temporalmente en Tinker para comprobar esos casos.

## 2. Detección de solapamientos entre reservas

`RoomAvailabilityService::haySolapamiento()` recibe el identificador de una habitación física y las fechas solicitadas en formato `Y-m-d`. Si la salida es igual o anterior a la entrada, lanza una `InvalidArgumentException` con el mensaje «La salida debe ser posterior a la entrada.».

Para devolver `true`, debe encontrar una reserva de **la misma habitación** que comparta al menos una noche con la estancia solicitada y que siga bloqueando esas fechas.

### Cuándo se comparte una noche

Las dos condiciones deben cumplirse a la vez:

```text
check_out > entradaNueva
check_in  < salidaNueva
```

Las comparaciones son estrictas porque el día de salida queda libre para otra estancia. Una reserva del 10 al 12 ocupa las noches del 10 y del 11. Otro huésped puede salir el día 10 o entrar el día 12 sin compartir ninguna de esas noches.

### Qué reservas bloquean las fechas

| Estado almacenado | Condición en el momento de la consulta | ¿Bloquea? |
|---|---|---|
| `confirmed` | Cualquier valor de `confirmation_expires_at` | Sí |
| `pending` | `confirmation_expires_at` es posterior a la hora actual | Sí |
| `pending` | `confirmation_expires_at` es igual o anterior a la hora actual | No |
| `cancelled` | Cualquier valor de `confirmation_expires_at` | No |

Cada nueva solicitud pendiente recibe una fecha de caducidad. Al vencer el plazo, la fila conserva `status = 'pending'`. La aplicación deduce que está caducada al comparar la fecha límite con la hora actual. Las reservas confirmadas anteriores a la migración siguen bloqueando las fechas aunque tengan `confirmation_expires_at` y `confirmed_at` a `NULL`.

La regla utiliza el mismo límite para la disponibilidad y la confirmación. Si una solicitud caduca a las **18:10:00**, a las **18:09:59** todavía bloquea la habitación y admite confirmación. A las **18:10:00** deja de bloquearla y ya no puede confirmarse.

### Casos de referencia

Las fechas de la tabla corresponden a diciembre de 2026 y a la misma habitación física.

| Reserva existente | Entrada solicitada | Salida solicitada | Resultado de `haySolapamiento()` |
|---|---|---|---|
| Sin reservas | 10 dic. | 12 dic. | `false` |
| Del 10 al 12, confirmada | 11 dic. | 13 dic. | `true`: comparten la noche del 11 |
| Del 10 al 12, confirmada | 12 dic. | 14 dic. | `false`: la nueva entrada coincide con la salida existente |
| Del 10 al 12, confirmada | 8 dic. | 10 dic. | `false`: la nueva salida coincide con la entrada existente |
| Del 10 al 12, pendiente y vigente | 11 dic. | 13 dic. | `true`: la solicitud todavía bloquea la noche del 11 |
| Del 10 al 12, pendiente y caducada | 11 dic. | 13 dic. | `false` |
| Del 10 al 12, cancelada | 11 dic. | 13 dic. | `false` |
| Cualquier estado | 10 dic. | 10 dic. | `InvalidArgumentException`: estancia de cero noches |
| Cualquier estado | 12 dic. | 10 dic. | `InvalidArgumentException`: salida anterior a la entrada |

## 3. Disponibilidad y hora de reintento

### Disponibilidad de una habitación

`RoomAvailabilityService::estaDisponible()` recibe el identificador interno de la habitación y las fechas de la estancia. Primero llama a `haySolapamiento()`. Si existe una reserva que bloquea alguna de las noches, devuelve `false`. Si las fechas están libres, comprueba que la habitación existe y que `rooms.operational_status` es `active`.

Por ejemplo, para la habitación `201` del Hotel Restaurante Las Vegas, con entrada el 15/12/2026 y salida el 17/12/2026:

| Estado operativo | `haySolapamiento()` | `estaDisponible()` |
|---|---|---|
| `active` | `false` | `true` |
| `maintenance` | `false` | `false` |
| `active` | `true` | `false` |

Para incluir una habitación en los resultados, `DisponibilidadController::index()` exige además que `ReservationPriceCalculator::calculate()` pueda calcular el precio de **toda la estancia**. Si falta una tarifa o coinciden varias para una noche, la búsqueda omite esa habitación y continúa con la siguiente.

### Cuándo sugerir que el huésped vuelva a consultar

Si la búsqueda queda sin habitaciones disponibles, la aplicación comprueba si alguna podría quedar libre al caducar una o varias solicitudes pendientes. La sugerencia solo tiene sentido para una habitación activa del establecimiento y con tarifas válidas para todas las noches solicitadas.

`RoomAvailabilityService::posibleLiberacionPorCaducidad()` aplica estas reglas a cada habitación:

1. Busca las reservas que se solapan con la estancia solicitada.
2. Si alguna está confirmada, devuelve `null`. Aunque caduquen las pendientes, seguirá habiendo al menos una noche ocupada.
3. Si hay solicitudes pendientes vigentes, devuelve la **última** de sus fechas de caducidad. Ese es el primer instante en el que todas podrían haber dejado de bloquear la estancia.
4. Si no hay solicitudes pendientes vigentes, devuelve `null`.

El controlador compara las horas obtenidas para las habitaciones con tarifa y elige la **más temprana**. Por ejemplo, si la `201` tiene dos solicitudes que caducan a las 18:06 y a las 18:09, su posible liberación es a las 18:09. Si otra habitación válida podría quedar libre a las 18:07, la búsqueda sugiere volver a consultar a las **18:07**.

La vista muestra la hora de reintento en el horario local del hotel (`Europe/Madrid`), incluidos los segundos. La hora es orientativa: si el primer huésped confirma a tiempo, su reserva seguirá bloqueando la habitación.

## 4. Creación de una solicitud pendiente

`ReservationService::crear()` recibe, en este orden, el identificador de un huésped existente, el identificador interno de la habitación y las fechas de entrada y salida. Si la operación se completa, devuelve el identificador de la reserva creada.

En el flujo web, `ReservaController::store()` valida el formulario, comprueba Turnstile cuando está activado y verifica que la habitación pertenece al establecimiento. Después, una transacción agrupa la creación de la ficha del huésped y la llamada a `ReservationService::crear()`. Si la reserva falla, se revierte también la creación de esa ficha.

### Comprobaciones y guardado

1. El servicio busca la habitación en `rooms` y bloquea su fila mediante `lockForUpdate()` dentro de la transacción. Si la habitación no existe, lanza una `RuntimeException`.
2. Comprueba de nuevo la disponibilidad para las fechas solicitadas. Si la habitación está en mantenimiento o alguna reserva bloquea la estancia, lanza una `RuntimeException` con el mensaje «La habitación no está disponible para esas fechas.».
3. Vuelve a calcular el precio usando el `room_type_id` de la habitación. Si alguna noche carece de tarifa o tiene varias tarifas vigentes, se propaga la `DomainException` y se revierte la operación.
4. Inserta la reserva mediante `insertGetId()` y devuelve el identificador. La clave foránea `reservations_guest_id_foreign` exige que el huésped exista.

| Campo | Valor al crear la solicitud |
|---|---|
| `status` | `pending` |
| `created_at` y `updated_at` | Momento de creación |
| `confirmation_expires_at` | Momento de creación más diez minutos |
| `confirmed_at` | `NULL` |
| `total_price` | Suma de las tarifas aplicables a las noches de la estancia |

El bloqueo de la fila de la habitación se adquiere **antes de consultar la disponibilidad**. Si dos solicitudes intentan reservar la misma habitación, la segunda debe esperar a que finalice la transacción de la primera. Una solicitud pendiente y vigente ya bloquea las fechas que acaba de reservar.

## 5. Confirmación por correo electrónico

Una vez completada la transacción que guarda al huésped y la reserva, el controlador envía `ConfirmacionReservaMail` al correo facilitado en el formulario. La espera de una respuesta del servidor de correo se produce después de liberar el bloqueo de la habitación.

El mensaje contiene una URL temporal firmada con el identificador de la reserva y el `confirmation_expires_at` guardado en MariaDB. El plazo se cuenta desde la creación de la solicitud. Si se crea a las 18:00 y el correo sale a las 18:01, la caducidad sigue siendo a las 18:10.

### Apertura del enlace y confirmación

| Acción del huésped | Ruta | Efecto |
|---|---|---|
| Abrir «Revisar mi reserva» | `GET /reservas/{reservaId}/confirmar` | Muestra la habitación, las fechas y el precio. Si la solicitud está pendiente y vigente, muestra el botón de confirmación. |
| Pulsar «Confirmar reserva» | `POST /reservas/{reservaId}/confirmar` | Solicita el cambio de `pending` a `confirmed`. |

Ambas rutas utilizan el middleware `signed`. El formulario envía el `POST` a la misma URL firmada que abrió el huésped e incluye la protección CSRF. Si el enlace ha caducado o su firma es incorrecta, la aplicación devuelve un **403** con un aviso y un enlace a la consulta de disponibilidad.

`ReservationService::confirmar()` realiza una actualización condicionada al identificador de la reserva, al estado `pending` y a que `confirmation_expires_at` sea posterior a la hora actual. Si actualiza la fila, asigna `status = 'confirmed'`, registra `confirmed_at` y actualiza `updated_at` con el mismo instante.

Esta comprobación se repite al pulsar el botón porque el plazo puede vencer con la página abierta. Si el huésped confirma a las 18:04 y vuelve a pulsar a las 18:05, la segunda petición encuentra una reserva ya confirmada. La hora de confirmación se conserva en las 18:04.

### Fallos en el envío del correo

| Resultado del intento de envío | Tratamiento de la reserva |
|---|---|
| El servidor acepta el envío | La reserva continúa en `pending` hasta que el huésped confirme, recepción la cancele o venza el plazo. |
| Symfony recibe una respuesta SMTP inesperada con código permanente `5xx` | `ReservationService::cancelarPorRechazoDeCorreo()` cambia la reserva a `cancelled` si todavía está pendiente. En ese caso deja de bloquear la habitación inmediatamente. |
| Se pierde la conexión, no se puede verificar la aceptación o se recibe un error temporal `4xx` | El controlador registra el error, muestra un aviso y conserva el plazo original. Si el huésped recibió el enlace, puede utilizarlo mientras siga vigente. |

## 6. Efectos en el panel de recepción

El panel obtiene las reservas a través de las habitaciones del establecimiento de la cuenta autenticada. La caducidad afecta a tres operaciones:

| Operación | Comportamiento |
|---|---|
| Consultar una reserva | Una solicitud `pending` cuyo plazo ha vencido aparece como «Caducada». La fila conserva su estado en MariaDB. |
| Cancelar una reserva | Recepción puede cancelar una reserva `confirmed` o una `pending` vigente de su establecimiento. El servidor comprueba estas condiciones al recibir el `PATCH`, incluso si el botón seguía visible en una pestaña abierta antes de la caducidad. |
| Pasar una habitación a mantenimiento | El cambio de estado operativo se guarda. Recepción recibe un aviso si existe una estancia en curso o futura, con `check_out` posterior al día actual, que esté confirmada o pendiente dentro de plazo. Una solicitud caducada deja de producir ese aviso. |

## 7. Casos de referencia y verificación

### Pruebas iniciales en Tinker

Las primeras comprobaciones se realizaron con la habitación `201` del Hotel Restaurante Las Vegas (`room_id = 1`), con entrada el 15/12/2026 y salida el 17/12/2026. La estancia comprendía las noches del 15 y del 16, ambas a 60 €.

| Prueba histórica | Resultado observado |
|---|---|
| Crear una reserva con el huésped inexistente `guest_id = 2` | MariaDB rechazó la inserción por la clave foránea del huésped, con el error `1452`. |
| Crear la estancia para Ana Prueba (`guest_id = 3`) | `crear()` devolvió `4` y guardó `total_price = 120.00`. En aquella versión, anterior a la confirmación por correo, el estado inicial era `confirmed`. |
| Solicitar otra vez la misma habitación para esas fechas | El servicio detectó el solapamiento con la reserva `4` y rechazó la segunda solicitud. |

### Verificación del flujo actual

La reserva n.º `17` se comprobó desde el navegador con Mailpit. Tras enviar el formulario, el correo mostró el número de la solicitud y permitió abrir la página de revisión. La habitación, las fechas y el precio coincidieron con los datos elegidos. Al pulsar «Confirmar reserva», se completó el cambio a `confirmed`.

| Prueba automática | Comportamiento verificado |
|---|---|
| `DisponibilidadHabitacionTest` | Bloqueo de pendientes vigentes, liberación en el instante exacto de caducidad, tratamiento de confirmadas y canceladas y hora de reintento en la búsqueda. |
| `ConfirmacionReservaTest` | Revisión previa, confirmación por `POST`, conservación de la primera hora de confirmación y rechazo al vencer el plazo. |
| `ReservaDesdeNavegadorTest` | Creación de la solicitud y envío al destinatario correcto, fallo de Turnstile, fallo incierto de correo y liberación inmediata tras un rechazo SMTP `550`. |
| `CancelacionReservaTest` | Aislamiento por establecimiento y rechazo de una cancelación solicitada después de la caducidad. |
| `CambioEstadoHabitacionTest` | Aislamiento por establecimiento y desaparición del aviso de mantenimiento en el instante en que vence la solicitud. |

En la verificación del 12 de diciembre de 2026, la batería completa de HostalManager finalizó con **24 pruebas superadas y 105 aserciones**. Para repetirla desde `aplicacion/`:

```bash
./vendor/bin/sail artisan test
```