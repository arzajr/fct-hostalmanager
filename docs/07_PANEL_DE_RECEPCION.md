# Panel de recepción

El personal accede al panel desde `/login`. En `/panel/reservas` puede consultar las reservas de su establecimiento y cancelar las que estén pendientes o confirmadas.

## Datos del huésped en el listado

En `/panel/reservas`, recepción puede identificar a la persona que hizo cada reserva y consultar sus datos de contacto en la misma fila. Después del número de habitación aparecen estas dos columnas:

| Columna | Información que muestra |
|---|---|
| Huésped | Nombre y apellidos de la persona que hizo la reserva. |
| Contacto | Teléfono y correo electrónico del huésped, uno por línea. |

Cada cuenta de recepción ve las reservas de su establecimiento. Si el establecimiento no tiene reservas, la tabla muestra el mensaje «Todavía no hay reservas en este establecimiento.».

## Consulta de habitaciones del establecimiento

Desde el listado de reservas, el enlace **Ver habitaciones** abre `/panel/habitaciones`. La pantalla requiere una sesión iniciada y muestra las habitaciones del establecimiento al que pertenece la cuenta de recepción, ordenadas por número.

| Columna | Información mostrada |
|---|---|
| Número | Número que identifica la habitación dentro del establecimiento, por ejemplo `201`. |
| Tipo | Nombre del tipo asignado a la habitación, por ejemplo «Doble». |
| Estado | Estado operativo de la habitación. `active` se muestra como «Activa» y `maintenance` como «En mantenimiento». |

El estado describe la condición operativa de la habitación. Una habitación activa puede tener reservas para determinadas fechas. La disponibilidad para una estancia concreta se comprueba en la [consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md).

La ruta `panel.habitaciones.index` está protegida por `auth`. El método `index()` de `Panel\HabitacionController` obtiene el establecimiento de la cuenta autenticada y filtra la consulta por `rooms.establishment_id`. Si el establecimiento no tiene habitaciones registradas, la vista muestra «Todavía no hay habitaciones en este establecimiento.».

Desde esta pantalla, **Ver reservas** devuelve al listado de reservas y **Cerrar sesión** permite salir del panel.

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