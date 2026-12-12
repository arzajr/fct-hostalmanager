# Reserva de una habitación desde el navegador

El huésped puede solicitar una habitación sin crear una cuenta. Al enviar el formulario, HostalManager guarda una reserva `pending` y bloquea la habitación durante diez minutos para las fechas elegidas. El huésped recibe un correo, revisa los datos de la estancia y pulsa **Confirmar reserva** para completar la operación.

| Acción del huésped | Petición | Resultado |
|---|---|---|
| Seleccionar **Reservar** en la búsqueda | `GET /habitaciones/{habitacionId}/reservar` | Se muestra el formulario con la habitación, las fechas y el precio. |
| Enviar los datos del huésped | `POST /habitaciones/{habitacionId}/reservar` | Se crea la solicitud pendiente y se envía el correo. |
| Abrir **Revisar mi reserva** desde el correo | `GET /reservas/{reservaId}/confirmar` | Se muestra el resumen. La reserva sigue pendiente. |
| Pulsar **Confirmar reserva** | `POST /reservas/{reservaId}/confirmar` | Si la solicitud sigue pendiente y vigente, pasa a `confirmed`. |

## 1. Selección de la habitación y consulta del precio

Desde la [consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md), el enlace **Reservar** abre el formulario de la habitación elegida y conserva las fechas de entrada y salida. Por ejemplo, al seleccionar la habitación 201 del 17 al 19 de diciembre de 2026, el navegador abre esta dirección:

```text
/habitaciones/1/reservar?entrada=2026-12-17&salida=2026-12-19
```

El `1` de la ruta es el identificador interno de la habitación. El `201` es el número que ve el huésped. Antes de mostrar el formulario, `ReservaController::create()` comprueba las fechas, localiza la habitación dentro del Hotel Restaurante Las Vegas, consulta su disponibilidad y calcula el precio.

| Situación al abrir el enlace | Respuesta de la aplicación |
|---|---|
| La entrada ya ha pasado | Vuelve a disponibilidad con las fechas introducidas y muestra «La fecha de entrada debe ser hoy o posterior.». |
| La habitación ya está ocupada o en mantenimiento | Vuelve a la búsqueda con las mismas fechas y muestra «La habitación ya no está disponible para esas fechas.». |
| Falta una tarifa o coinciden varias para alguna noche | Vuelve a la búsqueda con el aviso «No se puede calcular el precio de esta habitación para las fechas seleccionadas.». |
| La habitación está disponible y todas las noches tienen una tarifa inequívoca | Muestra el formulario, las fechas y el total de la estancia. |

En el ejemplo de la habitación 201, la entrada el día 17 y la salida el 19 comprenden dos noches. A 60 € por noche, el formulario muestra **120,00 €**. El enlace **Volver a la búsqueda** conserva las fechas seleccionadas.

![Ejemplo del formulario de la habitación 201 con las fechas, el precio de dos noches y los campos del huésped](capturas/reservas/reservas-1.png)

## 2. Datos del huésped y validación del formulario

El huésped introduce su nombre, apellidos, correo electrónico y teléfono. El formulario incluye la protección `@csrf` de Laravel y envía la entrada y la salida en campos ocultos. La ruta `reservas.store` dirige la petición a `ReservaController::store()`.

El controlador vuelve a validar los datos al recibir el envío. La entrada debe ser hoy o posterior y la salida debe ser posterior a la entrada. Esta segunda validación cubre, por ejemplo, un formulario que se abrió un día y se envió al siguiente.

Si falla la validación, Laravel vuelve al formulario antes de crear el huésped o la reserva. La vista recupera con `old()` el nombre, los apellidos, el correo y el teléfono. Los errores se muestran en español junto al campo correspondiente. Por ejemplo, un correo con formato incorrecto produce el mensaje «Introduce un correo electrónico válido.».

Los errores de entrada o salida aparecen debajo del precio. El enlace **Corregir las fechas en la búsqueda** permite elegir otra estancia y consultar de nuevo su importe.

### Límite de solicitudes

La ruta `POST /habitaciones/{habitacionId}/reservar` utiliza el middleware `throttle:5,1,reservas`. Para visitantes sin autenticar, permite cinco solicitudes por minuto por dirección IP. Los envíos con errores de validación también consumen intentos. Al superar el límite, Laravel devuelve `429 Too Many Requests`.

El límite afecta al envío de la solicitud. El huésped puede seguir consultando la disponibilidad y abriendo los formularios de las habitaciones.

### Verificación con Cloudflare Turnstile

Cuando Turnstile está activo, el navegador envía el token en el campo `cf-turnstile-response`. `TurnstileService::verificar()` lo valida con Cloudflare antes de iniciar la transacción. La petición tiene un tiempo máximo de espera de cinco segundos.

| Situación | Resultado |
|---|---|
| Verificación satisfactoria | Continúa la solicitud. |
| Token ausente o rechazado | El formulario muestra el error y permite repetir el intento. |
| Fallo de conexión o respuesta HTTP fallida | Se informa al huésped de la incidencia. El proceso se interrumpe antes de guardar datos o enviar el correo. |
| Turnstile desactivado en `local` o `testing` | La aplicación permite continuar sin consultar a Cloudflare. Esta configuración facilita la demostración local sin Internet. |

La configuración del entorno se describe en [Instalación y entorno](01_INSTALACION_Y_ENTORNO.md).

## 3. Creación de la solicitud pendiente

Una vez validados los datos y la habitación, `ReservaController::store()` inicia una transacción. Inserta la ficha del huésped en `guests` y llama a `ReservationService::crear()` con el identificador del huésped, la habitación y las fechas.

El servicio bloquea la fila de la habitación mediante `lockForUpdate()` y vuelve a comprobar su disponibilidad. Esta comprobación es necesaria porque otra persona puede haber solicitado la misma habitación mientras el formulario estaba abierto. También vuelve a calcular el precio con las tarifas aplicables a cada noche.

Si la operación se completa, se guardan los siguientes valores:

| Campo | Valor al enviar el formulario |
|---|---|
| `status` | `pending` |
| `confirmation_expires_at` | Diez minutos después de la creación de la solicitud |
| `confirmed_at` | `NULL` |
| `total_price` | Importe calculado para toda la estancia |

Si la habitación deja de estar disponible o el precio ya no puede calcularse, la transacción revierte también la creación del huésped. El navegador vuelve a disponibilidad con las fechas enviadas y el aviso correspondiente.

Una solicitud pendiente y vigente ya bloquea la habitación para estancias solapadas. El plazo comienza **cuando se crea la reserva**. Si se registra a las 18:00 y el correo sale a las 18:01, la hora límite sigue siendo las 18:10.

## 4. Correo, revisión y confirmación

Una vez completada la transacción, el controlador envía `ConfirmacionReservaMail` a la dirección indicada por el huésped. El correo contiene el número de la solicitud y el enlace **Revisar mi reserva**. Laravel genera la URL temporal firmada con el identificador de la reserva y la fecha `confirmation_expires_at` que ya está guardada.

Cuando el envío se completa, el navegador vuelve a disponibilidad y muestra:

> Hemos recibido tu solicitud de reserva. Dispones de 10 minutos para confirmarla mediante el enlace enviado a tu correo electrónico.

### Qué ocurre al abrir el enlace

`ConfirmacionReservaController::show()` muestra el número de reserva, la habitación, las fechas y el precio guardado. Abrir la página permite revisar esos datos. El botón **Confirmar reserva** aparece mientras la solicitud sigue en `pending` y su plazo continúa vigente.

Al pulsarlo, el formulario envía un `POST` a la misma URL firmada e incluye `@csrf`. `ReservationService::confirmar()` comprueba en la propia actualización que la reserva sigue pendiente y que su caducidad es posterior a la hora actual. Si actualiza la fila, guarda `status = 'confirmed'` y registra el instante en `confirmed_at`.

El navegador vuelve entonces a disponibilidad con el mensaje **«Reserva confirmada. Número de reserva: …»**. El precio se conserva tal como se calculó al crear la solicitud.

### Caducidad y segundo intento

| Situación | Resultado |
|---|---|
| El huésped confirma dentro del plazo | La reserva pasa a `confirmed` y se registra la hora de confirmación. |
| Vuelve a pulsar desde otra pestaña mientras el enlace sigue vigente | El controlador muestra un aviso y se conserva la hora de la primera confirmación. |
| Abre el enlace a tiempo y pulsa el botón después del vencimiento | El middleware `signed` devuelve un `403`. La página explica que el enlace ha caducado o no es válido y permite consultar la disponibilidad. |
| Intenta confirmar en el instante exacto del vencimiento | El servicio rechaza la actualización. Si la hora límite es 18:10:00, a las 18:10:00 la solicitud ya ha caducado. |
| Deja transcurrir el plazo sin confirmar | La fila conserva `pending`, recepción la ve como «Caducada» y deja de bloquear la habitación. |

### Incidencias en el envío del correo

El correo se envía después de guardar la solicitud. Por ello, un fallo en ese momento requiere decidir qué ocurre con la habitación que acaba de quedar bloqueada.

| Resultado del envío | Comportamiento |
|---|---|
| Se pierde la respuesta del servidor y no puede verificarse el envío | El huésped recibe un aviso. La reserva conserva su plazo original para que pueda usar el enlace si llega a recibirlo. |
| El servidor devuelve un rechazo SMTP permanente `5xx` | Si la solicitud sigue pendiente, pasa a `cancelled` y deja de bloquear la habitación inmediatamente. El huésped vuelve a la búsqueda con las fechas conservadas y un aviso. |

Las reglas de concurrencia, disponibilidad, precio y cambio de estado se detallan en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

## 5. Comprobaciones manuales

### Recorrido completo con Mailpit · Reserva n.º 18

La reserva n.º `18` permitió comprobar el recorrido desde el formulario hasta la confirmación en el entorno local.

| Paso | Resultado observado |
|---|---|
| Enviar el formulario con los datos del huésped | La aplicación indicó que la solicitud estaba pendiente de confirmación. |
| Abrir el correo capturado en Mailpit | El asunto hacía referencia a la reserva n.º 18 y el mensaje incluía **Revisar mi reserva**. |
| Abrir el enlace | El número de reserva, la habitación, las fechas y el precio coincidían con la solicitud. |
| Pulsar **Confirmar reserva** dentro del plazo | El navegador volvió a disponibilidad y mostró la confirmación de la reserva n.º 18. |

![Aviso de solicitud pendiente con el plazo de diez minutos para confirmar](capturas/reservas/reservas-4-solicitud-pendiente.png)

![Correo abierto en Mailpit con el número de reserva y el enlace Revisar mi reserva](capturas/reservas/reservas-5-correo-mailpit.png)

![Resumen de la solicitud con la habitación, las fechas, el precio y el botón Confirmar reserva](capturas/reservas/reservas-6-revision-antes-de-confirmar.png)

La siguiente captura histórica documenta el mensaje final con número de reserva. En el recorrido actual, ese mensaje aparece **después de pulsar el botón de confirmación de la página abierta desde el correo**.

![Captura histórica del mensaje de reserva confirmada con su número de referencia](capturas/reservas/reservas-2.png)

### Dos formularios abiertos para la misma habitación

En la prueba histórica se abrió la habitación **201** del **19 al 21 de diciembre de 2026** en dos pestañas mientras seguía libre. Cada pestaña utilizó los datos de un huésped de prueba distinto.

El primer envío guardó una reserva. Al enviar el segundo formulario sin recargar la página, la aplicación volvió a la búsqueda con las fechas seleccionadas y mostró **«La habitación ya no está disponible para esas fechas.»**. La comprobación posterior en Tinker encontró una sola reserva para la estancia y ningún huésped con el correo utilizado exclusivamente en el segundo intento.

En aquella versión, el primer envío confirmaba la reserva directamente. En el flujo actual, la primera solicitud ya bloquea esas fechas mientras esté `pending` y vigente. La comprobación de disponibilidad al enviar el segundo formulario sigue siendo necesaria.

![Aviso de habitación no disponible al enviar el formulario de la segunda pestaña](capturas/reservas/reservas-3.png)

### Estancia con una noche sin tarifa

Se utilizó la habitación **201**, con entrada el **30/12/2026** y salida el **02/01/2027**. La tarifa del tipo Doble cubría las noches del 30 y del 31 de diciembre. Faltaba el precio de la noche del 1 de enero.

| Comprobación | Resultado observado |
|---|---|
| Abrir directamente `/habitaciones/1/reservar?entrada=2026-12-30&salida=2027-01-02` | La aplicación volvió a disponibilidad con las fechas del enlace y el aviso «No se puede calcular el precio de esta habitación para las fechas seleccionadas.». |
| Enviar desde un formulario ya abierto la estancia del 30 de diciembre al 2 de enero | El servidor volvió a calcular el importe, detectó la noche sin tarifa y devolvió el mismo aviso. |

Tras el intento de envío, las consultas en Tinker devolvieron **cero huéspedes** con el correo de la prueba y **cero reservas** para esa habitación y esas fechas.

## 6. Pruebas automáticas

Las pruebas de navegador utilizan la base de datos `testing`. Las llamadas a Cloudflare y el envío de correo se simulan cuando corresponde. La recepción y el contenido del correo real de desarrollo se comprobaron por separado con Mailpit.

| Clase de prueba | Comportamiento verificado |
|---|---|
| `AccesoReservaHabitacionOcupadaTest` | Un enlace a una habitación ya ocupada devuelve al huésped a la búsqueda con un aviso. |
| `LimiteIntentosReservaTest` | En la prueba con solicitudes vacías, las cinco primeras reciben `422` y la sexta recibe `429`. |
| `ReservaDesdeNavegadorTest` | Una estancia de dos noches a 60 € genera una solicitud `pending` de 120 €, con caducidad a los diez minutos y un único correo para el huésped correcto. |
| `ReservaDesdeNavegadorTest` | Si falla la conexión con Turnstile, el formulario conserva los datos y no se crean huésped, reserva ni correo. |
| `ReservaDesdeNavegadorTest` | Un fallo incierto de correo conserva la solicitud. Un rechazo SMTP `550` la cancela y la habitación vuelve a estar disponible antes del vencimiento. |
| `ConfirmacionReservaTest` | Abrir el enlace muestra el resumen y conserva `pending`. Pulsar el botón dentro del plazo confirma la reserva. Repetir la petición conserva la primera hora de confirmación. |
| `ConfirmacionReservaTest` | Una página abierta antes del vencimiento devuelve `403` si el huésped pulsa después. En el instante exacto de caducidad, el servicio rechaza la confirmación. |

Para ejecutar desde `aplicacion/` las pruebas de solicitud y confirmación:

```bash
./vendor/bin/sail artisan test --filter=ReservaDesdeNavegadorTest
./vendor/bin/sail artisan test --filter=ConfirmacionReservaTest
```

En la verificación del **12 de diciembre de 2026**, la batería completa de HostalManager finalizó con **24 pruebas superadas y 105 aserciones**.