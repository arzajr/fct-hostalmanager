# Reserva de una habitación desde el navegador

## 1. Selección de la habitación y precio

Desde la [consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md), el enlace **Reservar** abre el formulario de la habitación elegida y conserva las fechas de entrada y salida. Por ejemplo, al seleccionar la habitación 201 del 17 al 19 de diciembre de 2026, el navegador abre esta dirección:

```text
/habitaciones/1/reservar?entrada=2026-12-17&salida=2026-12-19
```

El `1` de la ruta es el ID interno de la habitación. Antes de calcular el precio, `ReservaController::create()` comprueba que la entrada sea hoy o posterior y que la salida sea posterior a la entrada. Si se abre un enlace guardado cuya entrada ya ha pasado, el navegador vuelve a disponibilidad. El formulario de búsqueda conserva ambas fechas y muestra «La fecha de entrada debe ser hoy o posterior.».

Si las fechas son válidas, `ReservaController::create()` busca la habitación en el Hotel Restaurante Las Vegas y comprueba su disponibilidad con `RoomAvailabilityService::estaDisponible()`. Esta comprobación también se realiza al abrir un enlace guardado. Si la habitación ya está ocupada para esas fechas, el navegador vuelve a la búsqueda con la misma entrada y salida y muestra «La habitación ya no está disponible para esas fechas.».

Si la habitación está disponible, el controlador calcula el precio de la estancia con `ReservationPriceCalculator::calculate()`. Si alguna noche carece de tarifa o tiene varias tarifas vigentes, `create()` captura la `DomainException` y vuelve a la búsqueda con las fechas solicitadas y el aviso «No se puede calcular el precio de esta habitación para las fechas seleccionadas.».

La vista muestra el número **201**, las fechas de la estancia y un total de **120,00 €** por dos noches a 60 €. El enlace **Volver a la búsqueda** permite regresar a la consulta con las mismas fechas.

![Formulario de la habitación 201 con las fechas del 17 al 19 de diciembre, el precio de 120,00 € y los campos del huésped](capturas/reservas/reservas-1.png "Habitación, fechas, precio y datos del huésped")


### Apertura del enlace de reserva

Al abrir el enlace de reserva, `ReservaController::create()` valida las fechas, localiza la habitación en el establecimiento y consulta su disponibilidad mediante `RoomAvailabilityService::estaDisponible()`.

Si la habitación está ocupada, el sistema vuelve a la búsqueda con las mismas fechas y muestra el aviso «La habitación ya no está disponible para esas fechas.». Si está disponible, calcula el precio y, cuando hay tarifa para toda la estancia, muestra el formulario con el total.

Al confirmar la reserva se comprueba de nuevo la disponibilidad, ya que otra persona podría haber reservado la habitación mientras el huésped rellenaba el formulario.

## 2. Datos del huésped y confirmación

El huésped introduce su nombre, apellidos, correo electrónico y teléfono. Al pulsar **Confirmar reserva**, el formulario envía una petición `POST` a `/habitaciones/{habitacionId}/reservar`. La ruta `reservas.store` dirige el envío a `ReservaController::store()`.

El formulario incluye el token de Laravel mediante `@csrf` y envía la entrada y la salida en dos campos ocultos. Al pulsar **Confirmar reserva**, `ReservaController::store()` valida los datos del huésped y vuelve a comprobar las fechas. La entrada debe ser hoy o posterior en el momento del envío y la salida debe ser posterior a la entrada. Así se cubre también el caso de un formulario que quedó abierto hasta el día siguiente.

Si la entrada enviada ya ha pasado, el formulario muestra «La fecha de entrada debe ser hoy o posterior.» debajo del precio y conserva los datos del huésped. La validación ocurre antes de iniciar la transacción. Cuando los datos son válidos, el controlador comprueba que la habitación pertenezca al establecimiento y continúa con el guardado.

### Si falla la validación

Si `ReservaController::store()` rechaza algún dato del envío, Laravel vuelve al formulario antes de iniciar la transacción. En ese intento no se crea la ficha del huésped ni se guarda la reserva.

La vista recupera con `old()` el nombre, los apellidos, el correo electrónico y el teléfono. Si uno de estos campos contiene un error, `@error` muestra el mensaje en español junto al campo correspondiente. Por ejemplo, si el correo tiene un formato inválido, aparece «Introduce un correo electrónico válido.» y el huésped puede corregirlo sin volver a rellenar los demás campos.

Los errores de entrada o salida aparecen debajo del precio, junto al enlace **Corregir las fechas en la búsqueda**. El resumen de la estancia y los campos ocultos conservan las fechas con las que se calculó el precio mostrado.

## 3. Guardado de la reserva

El controlador inicia una transacción e inserta la ficha del huésped en `guests`. Con el ID obtenido, llama a `ReservationService::crear()` y le pasa también el ID de la habitación y las fechas validadas.

El servicio bloquea la fila de la habitación y vuelve a comprobar su disponibilidad para las fechas recibidas en el envío. Si la habitación sigue disponible, calcula de nuevo el importe con las tarifas vigentes para cada noche. Cuando el cálculo se completa, guarda la reserva con estado `confirmed` y el importe recién calculado en `total_price`. Las reglas se detallan en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

Si falla el cálculo porque falta una tarifa o coinciden varias para una noche, la excepción interrumpe la operación antes de insertar la reserva. La transacción del controlador revierte el alta del huésped. `ReservaController::store()` captura la `DomainException` fuera de la transacción y devuelve al usuario a la consulta de disponibilidad con las fechas enviadas y el mismo aviso de precio que al abrir el formulario.

Tras la confirmación, el navegador vuelve a la página de disponibilidad y muestra el número de reserva generado. En la prueba del **17 al 19 de diciembre**, al repetir la búsqueda para esas fechas, la habitación 201 dejó de aparecer entre los resultados.

![Página de disponibilidad con el mensaje de confirmación y el número de reserva generado](capturas/reservas/reservas-2.png "Confirmación de la reserva")

## 4. Prueba con dos pestañas

Se abrió el formulario de la habitación **201** del **19 al 21 de diciembre de 2026** en dos pestañas mientras seguía libre. En cada pestaña se introdujeron los datos de un huésped de prueba distinto.

| Acción | Resultado observado |
|---|---|
| Confirmar desde la primera pestaña. | La aplicación guardó la reserva y mostró su número. |
| Confirmar desde la segunda pestaña sin recargarla. | La aplicación volvió a la búsqueda con las fechas seleccionadas y mostró «La habitación ya no está disponible para esas fechas.». |

![Aviso de habitación no disponible al enviar el formulario que seguía abierto en la segunda pestaña](capturas/reservas/reservas-3.png "Rechazo del segundo intento de reserva")

La comprobación posterior en Tinker devolvió **una sola reserva confirmada** para la habitación y las fechas de la prueba. La búsqueda en `guests` del correo utilizado exclusivamente en la segunda pestaña devolvió `false`. Al rechazarse el segundo intento, la transacción revirtió también el alta de ese huésped.

## 5. Prueba con una noche sin tarifa

Se utilizó la habitación **201** con entrada el **30/12/2026** y salida el **02/01/2027**. La tarifa del tipo Doble cubría las noches del 30 y del 31 de diciembre. Faltaba el precio de la noche del 1 de enero.

| Acción | Resultado observado |
|---|---|
| Abrir directamente `/habitaciones/1/reservar?entrada=2026-12-30&salida=2027-01-02`. | La aplicación volvió a disponibilidad con las fechas del enlace y mostró «No se puede calcular el precio de esta habitación para las fechas seleccionadas.». |
| Abrir el formulario para el 22–24 de diciembre, cambiar en el inspector los campos ocultos `entrada` y `salida` a `2026-12-30` y `2027-01-02`, completar los datos del huésped y pulsar **Confirmar reserva**. | La aplicación volvió a disponibilidad con las fechas enviadas y mostró el mismo aviso. |

Después del envío, se hicieron dos consultas en Tinker. La primera devolvió **cero huéspedes** con el correo utilizado en la prueba. La segunda devolvió **cero reservas** para la habitación 201 del Hotel Restaurante Las Vegas con esa entrada y esa salida.

## 6. Prueba automática de confirmación de reserva

La prueba `tests/Feature/ReservaDesdeNavegadorTest.php` reproduce las dos peticiones del formulario con una habitación libre y una tarifa de 60,00 € por noche. Utiliza la base de datos de pruebas y calcula las fechas en cada ejecución.

| Petición | Comportamiento que se comprueba |
|---|---|
| `GET /habitaciones/{habitacionId}/reservar` | El formulario se abre y la vista recibe un total de 120,00 € para dos noches. |
| `POST /habitaciones/{habitacionId}/reservar` | Se guardan los datos del huésped y una reserva vinculada a su ficha y a la habitación elegida, con la entrada y la salida solicitadas, el estado `confirmed` y un `total_price` de 120,00 €. |
| Respuesta al envío | Laravel redirige a la consulta de disponibilidad y el mensaje de confirmación incluye el identificador de la reserva guardada. |

Para ejecutar únicamente esta prueba desde `aplicacion/`:

```bash
./vendor/bin/sail artisan test tests/Feature/ReservaDesdeNavegadorTest.php
```

## Limitación de solicitudes de reserva

El envío del formulario de reserva está protegido mediante el middleware `throttle` de Laravel, configurado en `aplicacion/routes/web.php`.

```php
Route::post('/habitaciones/{habitacionId}/reservar', [ReservaController::class, 'store'])
    ->middleware('throttle:5,1,reservas')
    ->whereNumber('habitacionId')
    ->name('reservas.store');
```

La configuración establece los siguientes parámetros:

| Parámetro | Valor |
|---|---|
| Solicitudes máximas | 5 |
| Intervalo de tiempo | 1 minuto |
| Identificador para visitantes sin autenticar | Dirección IP |
| Prefijo del contador | `reservas` |
| Respuesta al superar el límite | HTTP `429 Too Many Requests` |

El límite se aplica exclusivamente al envío del formulario de reserva. El huésped puede continuar consultando la disponibilidad y accediendo a los formularios de las habitaciones.

Las solicitudes que contienen datos incorrectos también consumen intentos.

### Prueba automática

El archivo `aplicacion/tests/Feature/LimiteIntentosReservaTest.php` comprueba que las cinco primeras solicitudes con datos vacíos reciben una respuesta HTTP `422` y que la sexta recibe una respuesta HTTP `429`.

La prueba puede ejecutarse individualmente desde `aplicacion/`:

```bash
sail artisan test --filter=LimiteIntentosReservaTest
```

## Verificación mediante Cloudflare Turnstile

El formulario de reserva incorpora Cloudflare Turnstile como medida complementaria a la limitación de solicitudes.

El componente se encuentra en `resources/views/reservas/create.blade.php`, entre el resumen de la estancia y el botón de confirmación.

### Funcionamiento

1. El huésped cumplimenta el formulario de reserva.
2. Cloudflare realiza la verificación y genera un token temporal.
3. El navegador envía el token junto con los datos del huésped mediante el campo `cf-turnstile-response`.
4. Laravel valida los datos recibidos y consulta la API de Cloudflare.
5. Si la verificación es satisfactoria, continúa el proceso de reserva.

### Servicio de verificación

El servicio `App\Services\TurnstileService` centraliza la comunicación con Cloudflare mediante el cliente HTTP de Laravel.

| Método | Responsabilidad |
|---|---|
| `estaActivo()` | Determina si debe aplicarse la verificación según el entorno y la configuración. |
| `verificar()` | Envía el token a Cloudflare y comprueba la respuesta recibida. |

La petición HTTP tiene un tiempo máximo de espera de cinco segundos. La verificación se realiza antes de iniciar la transacción que registra al huésped y la reserva.

### Gestión de errores

| Situación | Comportamiento |
|---|---|
| Token ausente | Se solicita completar la verificación. |
| Token rechazado | Se muestra un mensaje de error y se permite repetir el intento. |
| Fallo de conexión | Se informa al huésped de que no se ha podido contactar con el servicio. |
| Respuesta HTTP fallida | Se informa de la indisponibilidad del servicio. |
| Servicio desactivado en local | Se omite la verificación y se permite continuar con la reserva. |

Cuando la verificación falla, el formulario conserva los datos introducidos por el huésped y se interrumpe el proceso antes de realizar inserciones en la base de datos.

### Pruebas automáticas

El archivo `aplicacion/tests/Feature/ReservaDesdeNavegadorTest.php` utiliza `Http::fake()` para simular la comunicación con Cloudflare.

Se comprueban dos escenarios:

- Confirmación de una reserva de dos noches con una verificación satisfactoria.
- Interrupción de la reserva ante un fallo de conexión, comprobando el mensaje de error, la conservación del correo electrónico y la ausencia de nuevos huéspedes y reservas.

Las pruebas pueden ejecutarse desde `aplicacion/`:

```bash
sail artisan test --filter=ReservaDesdeNavegadorTest
```