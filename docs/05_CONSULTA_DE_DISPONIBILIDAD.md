# Consulta de disponibilidad de habitaciones

## 1. Consulta desde el navegador

La portada (`/`) redirige a `/disponibilidad`. Desde esa página, cualquier visitante puede consultar las habitaciones del Hotel Restaurante Las Vegas sin iniciar sesión. En la primera visita se muestra el formulario con los campos **Entrada** y **Salida** vacíos.

![Formulario de disponibilidad con los campos Entrada y Salida vacíos](capturas/disponibilidad/disponibilidad-1.png)

Al pulsar **Buscar habitaciones**, el navegador envía las fechas mediante una petición `GET`. Por ejemplo, una consulta del 17 al 19 de diciembre de 2026 genera esta dirección:

```text
/disponibilidad?entrada=2026-12-17&salida=2026-12-19
```

El formulario conserva las fechas seleccionadas. Para aparecer en los resultados, una habitación debe estar activa, tener libres todas las noches solicitadas y contar con exactamente una tarifa aplicable a cada noche.

Cada resultado muestra el número de habitación y un enlace **Reservar**. El enlace abre el formulario de esa habitación con las mismas fechas. Consultar la disponibilidad no bloquea la habitación: el bloqueo comienza cuando se guarda una solicitud de reserva pendiente. El proceso continúa en [Reserva desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 2. Cómo se obtiene el resultado

La ruta `GET /disponibilidad`, definida en `aplicacion/routes/web.php`, dirige la petición a `DisponibilidadController::index()`.

1. **Validación de fechas.** Si la petición incluye `entrada` o `salida`, el controlador exige ambos campos en formato `Y-m-d`. La entrada puede ser hoy o una fecha posterior. La salida debe ser posterior a la entrada. Si falla la validación, el formulario muestra el error en español y recupera las fechas introducidas mediante `old()`.
2. **Selección de habitaciones.** El controlador relaciona `rooms` con `establishments`, filtra por el establecimiento `hotel-restaurante-las-vegas` y por `rooms.operational_status = 'active'`. Obtiene las habitaciones ordenadas por número, junto con su identificador y el de su tipo. Una habitación en mantenimiento queda fuera tanto de los resultados como del cálculo de la hora de reintento.
3. **Comprobación de disponibilidad.** Para cada habitación, `RoomAvailabilityService::estaDisponible()` comprueba si alguna reserva bloquea las fechas solicitadas. Si la habitación está ocupada, `posibleLiberacionPorCaducidad()` determina si el vencimiento de solicitudes pendientes podría dejar libre toda la estancia.
4. **Comprobación de tarifas.** Para las habitaciones libres y las que podrían liberarse, `ReservationPriceCalculator::calculate()` comprueba todas las noches. Si falta una tarifa o coinciden varias para alguna noche, el controlador descarta esa habitación. Así se evita sugerir al huésped que vuelva a una hora concreta por una estancia cuyo precio no puede calcularse.
5. **Presentación.** Tras una búsqueda válida, la vista `disponibilidad.blade.php` recibe `$disponibles` y `$reintentarDesde`. La primera variable contiene las habitaciones que se pueden solicitar en ese momento. La segunda solo contiene una fecha y hora cuando la lista está vacía y existe una posibilidad de reintento. En la primera visita, `@isset($disponibles)` permite mostrar el formulario sin anunciar una búsqueda sin resultados.

### Qué reservas bloquean las fechas

Una reserva existente comparte alguna noche con la estancia solicitada cuando se cumplen las dos condiciones siguientes:

```text
check_out > entrada solicitada
check_in  < salida solicitada
```

Para la misma habitación y fechas solapadas se aplica esta regla:

| Situación de la reserva existente | ¿Bloquea la habitación? |
|---|---|
| `confirmed` | Sí, también en reservas antiguas sin fecha de caducidad. |
| `pending` con plazo de confirmación vigente | Sí, mientras `confirmation_expires_at` sea posterior a la hora actual. |
| `pending` cuyo plazo ha llegado o vencido | No. Desde el instante exacto de caducidad deja de bloquear. |
| `cancelled` | No. |

Si una solicitud caduca a las **18:10:00**, a las **18:09:59** todavía bloquea la habitación. Una nueva consulta a las **18:10:00** ya puede mostrarla, siempre que cumpla las demás condiciones. La fila puede seguir almacenada como `pending`: el servicio comprueba la fecha límite en cada búsqueda.

Las reglas de solapamiento, caducidad y cálculo del precio se detallan en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

## 3. Qué ve el huésped cuando no hay habitaciones

Ante una búsqueda válida sin resultados, la página muestra **«No hay habitaciones disponibles para estas fechas.»**. El mensaje que lo acompaña depende de si alguna habitación podría quedar libre para **toda la estancia**.

| Situación | Indicación al huésped |
|---|---|
| Existe una habitación activa con tarifa completa y únicamente la bloquean solicitudes pendientes vigentes. | «Hay solicitudes pendientes de confirmación. Puedes volver a consultar la disponibilidad a partir de las …». |
| Ninguna habitación cumple esas condiciones. Por ejemplo, la única habitación tiene una reserva confirmada, está en mantenimiento o carece de tarifa para una noche. | «Prueba con otras fechas.». |

### Cómo se elige la hora de reintento

Para **una misma habitación**, se toma la última caducidad de las solicitudes pendientes que se solapan con las fechas buscadas. Si una solicitud bloquea la primera noche hasta las 18:06 y otra bloquea la segunda hasta las 18:09, la primera hora útil para consultar esa habitación es **18:09**. Si además existe una reserva confirmada que ocupa cualquiera de las noches, se descarta esa habitación para el aviso.

Entre **varias habitaciones** que podrían liberarse, se elige la hora más temprana. Si la habitación 201 podría quedar libre a las 18:09 y la 202 a las 18:07, la página sugiere volver a consultar a las **18:07**.

La vista muestra la hora local del hotel (`Europe/Madrid`) con horas, minutos y segundos. El huésped puede repetir la búsqueda a partir de ese momento. La disponibilidad dependerá de lo ocurrido entretanto: si el otro huésped confirmó su solicitud dentro del plazo, la habitación seguirá ocupada.

## 4. Pruebas desde el navegador

Las siguientes comprobaciones conservan los ejemplos utilizados durante el desarrollo. En las pruebas de diciembre de 2026, la reserva **n.º 4** ocupaba la habitación **201** del **15 al 17 de diciembre**. La estancia comprendía las noches del 15 y del 16.

### 4.1. Búsqueda durante una estancia confirmada

**Entrada:** 15/12/2026 · **Salida:** 17/12/2026

La habitación 201 quedó fuera del resultado porque las noches solicitadas coincidían con las de la reserva confirmada. La página mostró «No hay habitaciones disponibles para estas fechas.».

![Consulta del 15 al 17 de diciembre sin habitaciones disponibles](capturas/disponibilidad/disponibilidad-2.png)

### 4.2. Nueva entrada el día de salida

**Entrada:** 17/12/2026 · **Salida:** 19/12/2026

La búsqueda mostró «Habitación 201». La reserva anterior terminaba el día 17 y la nueva estancia comenzaba ese mismo día. Ambas eran compatibles porque no compartían ninguna noche.

La captura corresponde al momento en que la habitación todavía estaba libre para la segunda estancia.

![Habitación 201 disponible al comenzar la nueva estancia el día de salida de la anterior](capturas/disponibilidad/disponibilidad-3.png)

### 4.3. Entrada y salida en la misma fecha

**Entrada:** 17/12/2026 · **Salida:** 17/12/2026

El formulario mostró «La salida debe ser posterior a la entrada.». Ambos campos conservaron el día 17, lo que permitió corregir la salida sin volver a introducir la entrada.

![Formulario con el 17 de diciembre en ambos campos y el error de fecha de salida](capturas/disponibilidad/disponibilidad-4.png)

### 4.4. Estancia con una noche sin tarifa

**Entrada:** 30/12/2026 · **Salida:** 02/01/2027

La estancia comprendía las noches del 30 y del 31 de diciembre y la del 1 de enero. La tarifa del tipo Doble cubría las dos noches de diciembre, pero faltaba el precio del 1 de enero. La habitación 201 quedó fuera de los resultados.

Con la regla de reintento, esta habitación tampoco puede dar lugar a una hora sugerida: aunque todas las noches quedasen libres, seguiría faltando una tarifa.

### 4.5. Fecha mínima de entrada

La prueba se realizó el 03/12/2026. Se mantuvo la salida en el 04/12/2026 y se cambió únicamente la entrada.

| Entrada solicitada | Resultado observado |
|---|---|
| 02/12/2026, día anterior a la consulta | El formulario mostró «La fecha de entrada debe ser hoy o posterior.». |
| 03/12/2026, mismo día de la consulta | La aplicación aceptó las fechas y mostró el resultado de disponibilidad. |

## 5. Pruebas automáticas de disponibilidad y caducidad

`aplicacion/tests/Feature/DisponibilidadHabitacionTest.php` comprueba la disponibilidad en el servicio y los mensajes que recibe el huésped al consultar `/disponibilidad`.

| Grupo de pruebas | Qué se comprueba |
|---|---|
| Solicitudes pendientes | Una solicitud vigente bloquea la habitación. Una vencida y otra que caduca exactamente en el momento de la consulta permiten ofrecerla. |
| Reservas confirmadas | Siguen bloqueando aunque el plazo original haya vencido o la fecha de caducidad sea `NULL`. |
| Reservas canceladas | Dejan de bloquear incluso si la fecha límite original sigue en el futuro. |
| Búsqueda con la única habitación bloqueada por una pendiente | La lista queda vacía y se muestra la hora de reintento. En la prueba, la búsqueda se realiza a las 18:00:35 y la página indica las 18:10:35. |
| Búsqueda con la única habitación bloqueada por una confirmada | La lista queda vacía y se muestra «Prueba con otras fechas.». La página omite la sugerencia de reintento. |

Desde `aplicacion/` se puede ejecutar esta clase con:

```bash
./vendor/bin/sail artisan test --filter=DisponibilidadHabitacionTest
```

En la verificación del 12 de diciembre de 2026 pasaron **8 pruebas con 14 aserciones**.