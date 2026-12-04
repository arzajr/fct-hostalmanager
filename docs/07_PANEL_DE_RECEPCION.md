# Panel de recepción

El personal accede al panel desde `/login`. En `/panel/reservas` puede consultar las reservas de su establecimiento y cancelar las que estén pendientes o confirmadas.

## Datos del huésped en el listado

En `/panel/reservas`, recepción puede identificar a la persona que hizo cada reserva y consultar sus datos de contacto en la misma fila. Después del número de habitación aparecen estas dos columnas:

| Columna | Información que muestra |
|---|---|
| Huésped | Nombre y apellidos de la persona que hizo la reserva. |
| Contacto | Teléfono y correo electrónico del huésped, uno por línea. |

Cada cuenta de recepción ve las reservas de su establecimiento. Si el establecimiento no tiene reservas, la tabla muestra el mensaje «Todavía no hay reservas en este establecimiento.».

## Pruebas desde el navegador

| Prueba | Resultado observado |
|---|---|
| Acceso sin sesión | Al abrir `/panel/reservas`, la aplicación redirigió a `/login`. |
| Contraseña incorrecta | El formulario mostró el error, conservó el correo y dejó vacío el campo de contraseña. |
| Acceso con credenciales válidas | La cuenta de recepción de Las Vegas accedió al listado de sus cinco reservas. |
| Listado por establecimiento | La cuenta del Hostal de prueba vio el listado vacío mientras Las Vegas tenía cinco reservas. |
| Cancelación | Al cancelar la reserva 7, apareció la confirmación. La fila siguió visible con estado `cancelled` y desapareció su botón de cancelación. |
| Disponibilidad tras cancelar | La habitación 201 volvió a aparecer para el periodo del 17 al 19 de diciembre de 2026. El formulario mostró un precio de 120,00 € por las dos noches. |
| Cierre de sesión | El botón redirigió a `/login`. Al abrir directamente `/panel/reservas` en la misma ventana, la aplicación volvió a pedir las credenciales. |

## Prueba automática de cancelación entre establecimientos

`tests/Feature/CancelacionReservaTest.php` crea dos establecimientos en la base de datos `testing`, una cuenta de recepción vinculada al hostal A y una reserva confirmada en una habitación del hostal B.

La prueba envía la solicitud de cancelación con la cuenta del hostal A. Comprueba que la aplicación redirige al listado con el aviso «No se ha podido cancelar la reserva.» y que la reserva del hostal B conserva el estado `confirmed`.

Para ejecutarla desde `aplicacion/`:

```bash
sail artisan test tests/Feature/CancelacionReservaTest.php
```

Resultado obtenido: prueba superada con 4 comprobaciones.