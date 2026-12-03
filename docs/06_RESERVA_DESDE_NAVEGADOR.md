# Reserva de una habitación desde el navegador

## 1. Selección de la habitación y precio

Desde la [consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md), el enlace **Reservar** abre el formulario de la habitación elegida y conserva las fechas de entrada y salida. Por ejemplo, al seleccionar la habitación 201 del 17 al 19 de diciembre de 2026, el navegador abre esta dirección:

```text
/habitaciones/1/reservar?entrada=2026-12-17&salida=2026-12-19
```

El `1` de la ruta es el ID interno de la habitación. `ReservaController::create()` valida las fechas, busca la habitación en el Hotel Restaurante Las Vegas y obtiene su tipo para calcular el precio con `ReservationPriceCalculator::calculate()`.

La vista muestra el número **201**, las fechas de la estancia y un total de **120,00 €** por dos noches a 60 €. El enlace **Volver a la búsqueda** permite regresar a la consulta con las mismas fechas.

![Formulario de la habitación 201 con las fechas del 17 al 19 de diciembre, el precio de 120,00 € y los campos del huésped](capturas/reservas/reservas-1.png "Habitación, fechas, precio y datos del huésped")

## 2. Datos del huésped y confirmación

El huésped introduce su nombre, apellidos, correo electrónico y teléfono. Al pulsar **Confirmar reserva**, el formulario envía una petición `POST` a `/habitaciones/{habitacionId}/reservar`. La ruta `reservas.store` dirige el envío a `ReservaController::store()`.

El formulario incluye el token de Laravel mediante `@csrf` y envía la entrada y la salida en dos campos ocultos. El controlador valida los datos del huésped, comprueba que la salida sea posterior a la entrada y verifica que la habitación pertenezca al establecimiento.

## 3. Guardado de la reserva

El controlador inicia una transacción e inserta la ficha del huésped en `guests`. Con el ID obtenido, llama a `ReservationService::crear()` y le pasa también el ID de la habitación y las fechas validadas.

El servicio bloquea la fila de la habitación y comprueba de nuevo su disponibilidad. Esta segunda comprobación cubre el tiempo transcurrido desde que el huésped abrió el formulario. Si la habitación sigue libre, el servicio calcula el importe con las tarifas de la estancia y guarda la reserva con estado `confirmed` y el precio en `total_price`. Las reglas se detallan en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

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