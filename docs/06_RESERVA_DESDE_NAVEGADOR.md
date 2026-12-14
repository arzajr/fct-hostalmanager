# Reserva de una habitación desde el navegador

El huésped puede solicitar una habitación sin crear una cuenta. Desde la consulta de disponibilidad selecciona las fechas de entrada y salida, indica el número de huéspedes y elige una habitación con capacidad suficiente.

Al enviar el formulario, HostalManager guarda una reserva `pending` y bloquea la habitación completa durante diez minutos para las fechas elegidas. El titular recibe un correo electrónico con el resumen de la estancia y un enlace temporal firmado que permite completar la confirmación.

| Acción del huésped | Petición | Resultado |
|---|---|---|
| Seleccionar **Reservar** en la búsqueda | `GET /habitaciones/{habitacionId}/reservar` | Se muestra el formulario con la habitación, las fechas, el número de huéspedes y el precio total. |
| Enviar los datos del titular | `POST /habitaciones/{habitacionId}/reservar` | Se crea la solicitud pendiente y se envía el correo electrónico. |
| Abrir **Confirmar mi reserva** desde el correo | `GET /reservas/{reservaId}/confirmar` | Se muestra el resumen de la estancia y el plazo de confirmación. La reserva sigue pendiente. |
| Pulsar **Confirmar reserva** | `POST /reservas/{reservaId}/confirmar` | Si la solicitud sigue pendiente y vigente, pasa a `confirmed`. |

## 1. Selección de la habitación y consulta del precio

Desde la [consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md), el enlace **Reservar** abre el formulario de la habitación elegida y conserva las fechas de entrada y salida y el número de huéspedes solicitado.

Por ejemplo, al seleccionar la habitación 201 para dos personas del 17 al 19 de diciembre de 2026, el navegador abre esta dirección:

```text
/habitaciones/1/reservar?entrada=2026-12-17&salida=2026-12-19&huespedes=2
```

El `1` de la ruta es el identificador interno de la habitación. El `201` es el número que ve el huésped.

Antes de mostrar el formulario, `ReservaController::create()` realiza las siguientes comprobaciones:

1. Valida las fechas y el número de huéspedes.
2. Localiza la habitación dentro del establecimiento.
3. Recupera la capacidad máxima de su tipo de habitación.
4. Comprueba que la ocupación solicitada no supere dicha capacidad.
5. Verifica la disponibilidad para todas las noches solicitadas.
6. Calcula el precio total de la estancia.

Estas comprobaciones se realizan también cuando el usuario accede directamente a la URL del formulario, sin pasar previamente por la búsqueda.

| Situación al abrir el enlace | Respuesta de la aplicación |
|---|---|
| La entrada ya ha pasado | Vuelve a disponibilidad y muestra «La fecha de entrada debe ser hoy o posterior.». |
| El número de huéspedes está ausente o es inválido | Vuelve a la búsqueda y muestra el error de validación correspondiente. |
| La ocupación supera la capacidad máxima | Vuelve a la búsqueda con el aviso «La habitación no tiene capacidad suficiente para los huéspedes indicados.». |
| La habitación ya está ocupada o en mantenimiento | Vuelve a la búsqueda con el aviso «La habitación ya no está disponible para esas fechas.». |
| Falta una tarifa o coinciden varias para alguna noche | Vuelve a la búsqueda con el aviso «No se puede calcular el precio de esta habitación para las fechas seleccionadas.». |
| La habitación cumple todas las condiciones | Muestra el formulario y el resumen de la estancia. |

### Resumen de la estancia

El formulario presenta una tarjeta con la información de la solicitud para que el huésped pueda revisarla antes de enviar sus datos.

| Dato | Ejemplo |
|---|---|
| Habitación | 201 |
| Entrada | 17/12/2026 |
| Salida | 19/12/2026 |
| Huéspedes | 2 |
| Precio total | 120,00 € |

El importe corresponde a dos noches a 60 € por habitación. La ocupación solicitada condiciona la posibilidad de reservar, pero no modifica la tarifa.

El enlace **Volver a la búsqueda** conserva los tres parámetros originales.

![Formulario de reserva con los datos del titular y el resumen de la estancia](capturas/reservas/reservas-1.png)

## 2. Datos del titular y validación del formulario

Cada reserva dispone de un único titular, responsable de facilitar los datos de contacto y completar la confirmación por correo electrónico.

El formulario solicita los siguientes datos:

| Campo | Validación |
|---|---|
| Nombre | Obligatorio, texto de hasta 100 caracteres. |
| Apellidos | Obligatorio, texto de hasta 150 caracteres. |
| Correo electrónico | Obligatorio, formato de correo válido y hasta 255 caracteres. |
| Teléfono | Obligatorio, texto de hasta 30 caracteres. |

El número de huéspedes incluye al titular y a sus acompañantes. En esta versión no se solicitan los datos individuales de las demás personas alojadas.

El formulario incorpora la protección `@csrf` de Laravel y conserva mediante campos ocultos los criterios seleccionados durante la búsqueda:

- `entrada`: fecha de inicio de la estancia.
- `salida`: fecha de finalización de la estancia.
- `huespedes`: número total de personas que ocuparán la habitación.

La ruta `reservas.store` dirige la petición a `ReservaController::store()`.

### Validación en el servidor

El controlador vuelve a validar los datos al recibir el formulario. La entrada debe corresponder al día actual o a una fecha posterior, la salida debe ser posterior a la entrada y la ocupación debe ser un número entero igual o superior a uno.

Los campos ocultos pueden modificarse desde el navegador. Por este motivo, la capacidad máxima se comprueba nuevamente dentro de `ReservationService::crear()` antes de guardar la reserva.

Si falla la validación del formulario, Laravel devuelve los errores antes de crear el huésped o la reserva. La vista recupera mediante `old()` el nombre, los apellidos, el correo electrónico y el teléfono.

Los errores se muestran en español junto al campo correspondiente. Por ejemplo, un correo con formato incorrecto produce el mensaje «Introduce un correo electrónico válido.».

Los errores relacionados con las fechas o el número de huéspedes aparecen en un bloque de aviso situado al inicio del formulario. El enlace **Corregir los datos en la búsqueda** permite modificar los criterios y consultar nuevamente la disponibilidad.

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

Una vez validados los datos y la habitación, `ReservaController::store()` inicia una transacción. Inserta la ficha del titular en `guests` y llama a `ReservationService::crear()` con el identificador del huésped, el identificador de la habitación, las fechas de entrada y salida y el número de huéspedes.

El servicio aplica `lockForUpdate()` sobre la consulta de la habitación y su tipo antes de comprobar la capacidad y la disponibilidad.

La repetición de estas comprobaciones permite detectar cambios producidos mientras el usuario mantenía abierto el formulario, como una solicitud realizada por otro huésped para las mismas fechas.

El precio se calcula nuevamente utilizando las tarifas aplicables a cada noche.

Si la operación se completa, se guardan los siguientes valores:

| Campo | Valor al enviar el formulario |
|---|---|
| `guest_id` | Identificador del titular de la reserva. |
| `guest_count` | Número total de huéspedes. |
| `room_id` | Identificador de la habitación seleccionada. |
| `check_in` | Fecha de entrada. |
| `check_out` | Fecha de salida. |
| `status` | `pending` |
| `confirmation_expires_at` | Diez minutos después de la creación de la solicitud. |
| `confirmed_at` | `NULL` |
| `total_price` | Importe calculado para toda la estancia. |

Si la capacidad resulta insuficiente, la habitación deja de estar disponible o el precio ya no puede calcularse, la transacción revierte también la creación del titular. El navegador vuelve a disponibilidad con los criterios de búsqueda y el aviso correspondiente.

Una solicitud pendiente y vigente bloquea la habitación completa para estancias solapadas, incluso cuando la ocupación solicitada es inferior a su capacidad máxima.

El plazo comienza **cuando se crea la reserva**. Si se registra a las 18:00 y el correo sale a las 18:01, la hora límite sigue siendo las 18:10.

## 4. Correo, revisión y confirmación

### Envío del correo electrónico

Una vez completada la transacción, el controlador recupera los datos de la reserva almacenada en MariaDB y envía `ConfirmacionReservaMail` a la dirección indicada por el titular.

El correo utiliza la plantilla `resources/views/emails/confirmacion-reserva.blade.php` e incluye:

- Nombre del establecimiento.
- Número de referencia de la solicitud.
- Número de habitación.
- Fechas de entrada y salida.
- Número de huéspedes.
- Precio total.
- Información sobre el plazo de confirmación.
- Botón **Confirmar mi reserva**.

Los datos del resumen proceden de la reserva almacenada, lo que permite conservar el precio y la ocupación registrados durante la creación de la solicitud.

Laravel genera una URL temporal firmada con el identificador de la reserva y la fecha `confirmation_expires_at`. La URL permite verificar su integridad y limitar su periodo de validez.

Cuando el envío se completa, el navegador vuelve a disponibilidad y muestra el siguiente aviso:

> Hemos recibido tu solicitud de reserva. Dispones de 10 minutos para confirmarla mediante el enlace enviado a tu correo electrónico.

### Presentación del correo

El mensaje mantiene la identidad visual de HostalManager mediante una tarjeta central, el fondo claro de la aplicación, una sección de resumen y un botón principal con el color corporativo `#1E3A5F`.

La maquetación utiliza tablas y estilos CSS en línea para favorecer la compatibilidad con los clientes de correo electrónico. La plantilla es independiente de Bootstrap y Vite.

### Revisión de la solicitud

Al pulsar **Confirmar mi reserva** en el correo, el navegador realiza una petición `GET` a la URL firmada.

`ConfirmacionReservaController::show()` recupera la reserva y los datos de la habitación y determina si la solicitud todavía admite confirmación.

La vista `resources/views/reservas/confirmacion.blade.php` presenta una tarjeta con el estado de la solicitud y el resumen de la estancia.

| Información | Procedencia |
|---|---|
| Número de reserva | `reservations.id` |
| Habitación | `rooms.number` |
| Entrada | `reservations.check_in` |
| Salida | `reservations.check_out` |
| Huéspedes | `reservations.guest_count` |
| Precio total | `reservations.total_price` |
| Hora límite | `reservations.confirmation_expires_at` |

La hora límite se convierte a la zona horaria `Europe/Madrid` para mostrarla en el horario local del establecimiento.

Mientras la solicitud permanece pendiente y vigente, la página muestra el botón **Confirmar reserva** y advierte al huésped de que la habitación se encuentra bloqueada temporalmente.

La apertura del enlace permite revisar los datos sin modificar el estado de la reserva.

### Confirmación definitiva

Al pulsar **Confirmar reserva**, el formulario envía una petición `POST` a la misma URL firmada e incluye la protección `@csrf`.

`ReservationService::confirmar()` comprueba en la propia actualización que la reserva sigue pendiente y que su fecha de caducidad es posterior a la hora actual.

Si la actualización se completa, se realizan los siguientes cambios:

- `status` pasa de `pending` a `confirmed`.
- `confirmed_at` registra el instante de confirmación.
- `updated_at` registra el instante de actualización.

La habitación, las fechas, el número de huéspedes y el precio total se conservan.

El navegador vuelve entonces a disponibilidad con el mensaje **«Reserva confirmada. Número de reserva: …»**.

### Caducidad y segundo intento

| Situación | Resultado |
|---|---|
| El huésped confirma dentro del plazo. | La reserva pasa a `confirmed` y se registra la hora de confirmación. |
| Abre nuevamente el enlace de una reserva confirmada mientras la firma sigue vigente. | La página informa de que la reserva ya está confirmada y no muestra el botón de confirmación. |
| Vuelve a pulsar desde otra pestaña mientras el enlace sigue vigente. | El controlador muestra un aviso y se conserva la hora de la primera confirmación. |
| Abre el enlace a tiempo y pulsa el botón después del vencimiento. | El middleware `signed` rechaza la petición y devuelve un código HTTP `403` cuando la firma ha caducado. |
| Intenta confirmar en el instante exacto del vencimiento. | El servicio rechaza la actualización. Si la hora límite es 18:10:00, a las 18:10:00 la solicitud ya ha caducado. |
| Deja transcurrir el plazo sin confirmar. | La fila conserva `pending`, recepción la ve como «Caducada» y deja de bloquear la habitación. |

### Enlaces caducados o no válidos

Las rutas de revisión y confirmación utilizan el middleware `signed` de Laravel.

Cuando la firma del enlace es incorrecta o ha vencido, la aplicación gestiona la excepción `InvalidSignatureException` mediante la configuración de `bootstrap/app.php`.

Para las solicitudes web de confirmación se devuelve la vista `resources/views/reservas/enlace-no-valido.blade.php`, conservando el código HTTP `403`.

La pantalla informa de las posibles causas del problema, permite volver a consultar la disponibilidad y recuerda que una reserva ya confirmada no necesita una nueva solicitud.

Esta página no muestra información privada de la reserva asociada al enlace.

### Incidencias en el envío del correo

El correo se envía después de guardar la solicitud. Por ello, un fallo en ese momento requiere determinar qué ocurre con la habitación que acaba de quedar bloqueada.

| Resultado del envío | Comportamiento |
|---|---|
| Se pierde la respuesta del servidor y no puede verificarse el envío. | El huésped recibe un aviso. La reserva conserva su plazo original para que pueda utilizar el enlace si llega a recibirlo. |
| El servidor devuelve un rechazo SMTP permanente `5xx`. | Si la solicitud sigue pendiente, pasa a `cancelled` y deja de bloquear la habitación inmediatamente. |

En ambos casos, la redirección a disponibilidad conserva las fechas de entrada y salida y el número de huéspedes solicitado.

Las reglas de concurrencia, disponibilidad, ocupación, precio y cambio de estado se detallan en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

## 5. Comprobaciones manuales

### Recorrido completo con Mailpit y selección de ocupación

Se comprobó el recorrido completo de una reserva para dos huéspedes, desde la consulta de disponibilidad hasta la confirmación mediante correo electrónico.

| Paso | Resultado observado |
|---|---|
| Consultar disponibilidad para dos huéspedes. | La aplicación muestra las habitaciones compatibles con la ocupación solicitada. |
| Seleccionar una habitación. | El formulario conserva las fechas, el número de huéspedes y el precio calculado. |
| Volver a la búsqueda. | Se recuperan los tres criterios originales. |
| Enviar los datos del titular. | La aplicación registra una solicitud pendiente e informa del plazo de diez minutos. |
| Abrir el correo capturado en Mailpit. | El mensaje muestra el resumen de la estancia y el enlace de confirmación. |
| Acceder al enlace firmado. | La página muestra la ocupación, las fechas, el precio y la hora límite de confirmación. |
| Pulsar **Confirmar reserva** dentro del plazo. | La solicitud pasa a confirmada y se muestra el número de referencia. |

![Aviso de solicitud pendiente con el plazo de diez minutos para confirmar](capturas/reservas/reservas-4-solicitud-pendiente.png)

![Correo de confirmación en Mailpit con el resumen de la estancia y el número de huéspedes](capturas/reservas/reservas-5-correo-mailpit.png)

![Pantalla de revisión con la ocupación, el precio y la hora límite de confirmación](capturas/reservas/reservas-6-revision-antes-de-confirmar.png)

![Mensaje de reserva confirmada con su número de referencia](capturas/reservas/reservas-2.png)

### Comprobación de la ocupación almacenada

La reserva n.º `20` permitió verificar mediante Laravel Tinker que la ocupación se conserva después de completar la confirmación.

| Campo | Resultado observado |
|---|---|
| Habitación (`room_id`) | 1 |
| Entrada | 29/12/2026 |
| Salida | 31/12/2026 |
| Huéspedes | 2 |
| Estado | `confirmed` |
| Precio total | 120,00 € |
| Fecha de confirmación | 14/12/2026 a las 21:19:06 UTC |

La estancia comprende dos noches a 60 € por habitación. El importe registrado coincide con el calculado durante la solicitud.

### Acceso mediante un enlace caducado

Se comprobó el acceso a un enlace de confirmación cuyo periodo de validez había finalizado.

La aplicación mostró la pantalla de enlace caducado o no válido, sin exponer los datos de la reserva y ofreciendo la posibilidad de regresar a la consulta de disponibilidad.

![Pantalla personalizada de enlace caducado o no válido](capturas/reservas/reservas-7-enlace-caducado.png)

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

Estas comprobaciones se realizaron antes de incorporar la selección de ocupación. En la versión actual, el acceso directo al formulario requiere también el parámetro `huespedes`. La URL equivalente para dos personas es `/habitaciones/1/reservar?entrada=2026-12-30&salida=2027-01-02&huespedes=2`.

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
./vendor/bin/sail artisan test --filter=CapacidadHabitacionTest
```
En la verificación del **14 de diciembre de 2026**, la batería completa de HostalManager finalizó con **32 pruebas superadas y ninguna prueba fallida**.