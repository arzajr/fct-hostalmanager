# Panel de recepción

El personal accede al panel desde `/login`. Una vez iniciada la sesión, puede consultar las reservas y habitaciones de su establecimiento, cancelar una reserva y cambiar el estado operativo de una habitación. La confirmación de una solicitud recibida desde la web corresponde al huésped mediante el enlace enviado por correo.

## 1. Acceso y navegación

| Acción | Ruta | Resultado |
|---|---|---|
| Iniciar sesión | `/login` | Con credenciales válidas, la aplicación abre el listado de reservas. |
| Consultar reservas | `/panel/reservas` | Muestra las reservas del establecimiento de la cuenta autenticada. |
| Consultar habitaciones | `/panel/habitaciones` | Muestra las habitaciones del mismo establecimiento, ordenadas por número. |
| Cerrar sesión | `/logout` mediante `POST` | Finaliza la sesión y devuelve al formulario de acceso. |

Las rutas del panel están protegidas por el middleware `auth`. Si se intenta acceder sin una sesión iniciada, la aplicación redirige a `/login`.

Recepción puede cambiar de pantalla con los enlaces **Ver habitaciones** y **Ver reservas**. Ambas vistas incluyen el botón **Cerrar sesión**.

## 2. Consulta de reservas

En `/panel/reservas`, cada reserva se presenta en una tarjeta. Las tarjetas se ordenan por fecha de entrada y, cuando varias reservas tienen la misma entrada, por identificador de reserva.

| Dato | Qué ve recepción |
|---|---|
| Reserva | Número de referencia y etiqueta con el estado visible. |
| Huésped | Nombre y apellidos facilitados al solicitar la reserva. |
| Habitación | Número de la habitación asignada, por ejemplo `201`. |
| Estancia | Fechas de entrada y salida en formato `dd/mm/aaaa`. |
| Precio total | Importe guardado al crear la solicitud, expresado en euros con dos decimales. |
| Contacto | Teléfono y correo electrónico del huésped, con enlaces para llamar o escribir. |

`Panel\ReservaController::index()` relaciona `reservations` con `rooms` y `guests`. El filtro `rooms.establishment_id` limita el resultado al establecimiento de la cuenta autenticada. Si la consulta devuelve una lista vacía, la pantalla muestra «Todavía no hay reservas en este establecimiento.».

### Estado visible y acciones disponibles

| Estado en recepción | Condición | ¿Aparece «Cancelar reserva»? |
|---|---|---|
| Pendiente | `status = 'pending'` y el plazo de confirmación sigue vigente. | Sí |
| Caducada | `status = 'pending'` y se ha alcanzado o superado `confirmation_expires_at`. | No |
| Confirmada | `status = 'confirmed'`, incluso si se conserva una fecha límite anterior. | Sí |
| Cancelada | `status = 'cancelled'`. | No |

«Caducada» es un estado que se calcula al cargar el listado. La fila permanece en `pending` en MariaDB. Por ejemplo, si el plazo termina a las **18:10:00**, al cargar el panel a esa hora la tarjeta muestra **Caducada** y desaparece la acción de cancelación.

Una pestaña que ya estaba abierta conserva lo que se mostró al cargarla. Por eso el servidor vuelve a comprobar el estado y la caducidad cuando recibe una petición de cancelación.

## 3. Cancelación de una reserva

El botón **Cancelar reserva** envía una petición `PATCH` a `/panel/reservas/{reservaId}/cancelar`. `Panel\ReservaController::cancelar()` cambia el estado a `cancelled` cuando se cumplen estas condiciones en el momento de la actualización:

1. La reserva corresponde al identificador solicitado.
2. La habitación pertenece al establecimiento de la cuenta autenticada.
3. La reserva está confirmada o está pendiente y su fecha límite es posterior a la hora actual.

Si la actualización se realiza, recepción vuelve al listado y ve el mensaje «Reserva n cancelada.», donde `n` es el número de la reserva. La tarjeta conserva los datos de la estancia, muestra **Cancelada** y deja de ofrecer el botón. La cancelación libera las noches que bloqueaba esa reserva. Para que la habitación vuelva a aparecer en una búsqueda, además debe estar activa, tener tarifa para toda la estancia y estar libre de otros solapamientos.

Si ninguna fila cumple las condiciones, el panel muestra «No se ha podido cancelar la reserva.». Esto puede ocurrir si la solicitud caduca con el panel abierto, si ya estaba cancelada o si se intenta actuar sobre una reserva de otro establecimiento.

## 4. Consulta de habitaciones y mantenimiento

En `/panel/habitaciones`, `Panel\HabitacionController::index()` filtra las habitaciones por el establecimiento de la cuenta autenticada. La pantalla muestra el número, el tipo, el estado operativo y la acción disponible. Si el establecimiento no tiene habitaciones registradas, aparece «Todavía no hay habitaciones en este establecimiento.».

| Estado actual | Acción disponible | Efecto |
|---|---|---|
| Activa (`active`) | Poner en mantenimiento | La habitación deja de ofrecerse en las nuevas búsquedas. |
| En mantenimiento (`maintenance`) | Volver a activar | La habitación vuelve a poder ofrecerse para fechas con disponibilidad y tarifa completa. |

**Activa** indica que la habitación está operativa. Para saber si puede reservarse durante una estancia concreta, la aplicación comprueba también las fechas, las reservas y las tarifas. Estas reglas se explican en [Consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md).

### Aviso al pasar una habitación a mantenimiento

El cambio se envía mediante `PATCH` a `/panel/habitaciones/{habitacionId}/estado`. El controlador comprueba que la habitación pertenece al establecimiento de la cuenta, guarda el nuevo estado y muestra la confirmación.

Al pasar a mantenimiento, recepción recibe además un aviso si existe alguna reserva de esa habitación que cumpla **ambas condiciones**:

- Su salida es posterior al día actual. Esto incluye estancias en curso o futuras.
- Está confirmada o está pendiente con el plazo de confirmación todavía vigente.

Por ejemplo, para la habitación 201 el aviso es:

> La habitación 201 tiene reservas en curso o futuras. Revísalas en el panel de reservas.

**El cambio a mantenimiento queda guardado aunque aparezca el aviso.** Las reservas existentes conservan su estado y su habitación. Desde **Ver reservas**, recepción puede consultar las estancias afectadas y los datos de contacto de los huéspedes.

Una solicitud caducada deja de producir el aviso desde el instante exacto de vencimiento. También quedan fuera de esta comprobación las reservas canceladas y las estancias cuya salida es hoy o ya ha pasado.

## 5. Comprobaciones manuales desde el navegador

Estas comprobaciones corresponden a los datos disponibles durante las pruebas iniciales del panel.

| Prueba | Resultado observado |
|---|---|
| Abrir `/panel/reservas` sin sesión | La aplicación redirigió a `/login`. |
| Introducir una contraseña incorrecta | El formulario mostró el error, conservó el correo y dejó vacía la contraseña. |
| Acceder con la cuenta de recepción de Las Vegas | El listado mostró las cinco reservas que pertenecían al establecimiento en ese momento. |
| Acceder con la cuenta del Hostal de prueba | El listado estaba vacío aunque Las Vegas tenía reservas. |
| Cancelar la reserva n.º 7 | Apareció el mensaje de confirmación. La reserva siguió visible como cancelada y desapareció su botón de cancelación. |
| Buscar la habitación 201 tras cancelar la reserva n.º 7 | La habitación volvió a ofrecerse del 17 al 19 de diciembre de 2026. El formulario mostró 120,00 € por las dos noches. |
| Cerrar la sesión y volver a abrir `/panel/reservas` | La aplicación volvió a solicitar las credenciales. |

## 6. Pruebas automáticas

Las pruebas utilizan la base de datos `testing`. Para comprobar la caducidad se fija el reloj de la aplicación, lo que permite reproducir tanto una pestaña abierta antes del vencimiento como el instante exacto en que cambia el resultado.

| Clase de prueba | Escenario | Resultado verificado |
|---|---|---|
| `CancelacionReservaTest` | Recepción del hostal A intenta cancelar una reserva confirmada del hostal B. | El panel devuelve el aviso de cancelación fallida y la reserva del hostal B conserva `confirmed`. |
| `CancelacionReservaTest` | Recepción abre el panel a las 18:09. La solicitud caduca a las 18:10 y se pulsa el botón a las 18:11. | El servidor rechaza la cancelación. La fila conserva `pending`. Al cargar de nuevo el panel, la tarjeta muestra «Caducada» y desaparece el formulario de cancelación. |
| `CambioEstadoHabitacionTest` | Una cuenta intenta poner en mantenimiento una habitación de otro establecimiento. | La aplicación responde con `404` y la habitación conserva su estado original. |
| `CambioEstadoHabitacionTest` | Se pasa una habitación a mantenimiento a las 18:09:59 y se repite el cambio a las 18:10:00, cuando caduca su única solicitud pendiente. | Antes del vencimiento aparece el aviso de reserva futura. En el instante de caducidad se confirma el cambio a mantenimiento y el aviso desaparece. |

Desde `aplicacion/` se pueden ejecutar las dos clases por separado:

```bash
./vendor/bin/sail artisan test --filter=CancelacionReservaTest
./vendor/bin/sail artisan test --filter=CambioEstadoHabitacionTest
```

En la verificación del 12 de diciembre de 2026, `CancelacionReservaTest` superó **2 pruebas con 14 aserciones** y `CambioEstadoHabitacionTest` superó **2 pruebas con 10 aserciones**.