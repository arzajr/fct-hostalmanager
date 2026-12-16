# Consulta de disponibilidad de habitaciones

## 1. Consulta desde el navegador

La portada (`/`) redirige a `/disponibilidad`. Desde esa página, cualquier visitante puede consultar las habitaciones del Hotel Restaurante Las Vegas sin iniciar sesión.

El formulario recoge tres criterios de búsqueda.

| Campo | Descripción |
|---|---|
| Entrada | Fecha de llegada al establecimiento. |
| Salida | Fecha de finalización de la estancia. |
| Huéspedes | Número total de personas que ocuparán la habitación, incluido el titular de la reserva. |

En la primera visita, los campos de entrada y salida aparecen vacíos y el número de huéspedes tiene un valor inicial de uno.

![Formulario de disponibilidad con fechas y número de huéspedes](capturas/disponibilidad/disponibilidad-1.png)

Al pulsar **Buscar habitaciones**, el navegador envía los tres parámetros mediante una petición `GET`. Por ejemplo, una consulta para dos huéspedes del 10 al 12 de enero de 2027 genera la siguiente dirección.

```text
/disponibilidad?entrada=2027-01-10&salida=2027-01-12&huespedes=2
```

El formulario conserva los criterios introducidos después de realizar la búsqueda.

Para aparecer en los resultados, una habitación debe cumplir las siguientes condiciones.

- Pertenecer al establecimiento consultado.
- Encontrarse en estado operativo activo.
- Disponer de capacidad suficiente para los huéspedes solicitados.
- Tener libres todas las noches de la estancia.
- Contar con exactamente una tarifa aplicable a cada noche.

### Resultados de la búsqueda

El resumen muestra las fechas de entrada y salida, el número de huéspedes y el número de noches. Las habitaciones que coinciden con la ocupación solicitada aparecen primero. Las de mayor capacidad se ofrecen a continuación, ordenadas por capacidad y número de habitación.

Cada tarjeta permite comparar las opciones antes de abrir el formulario de reserva.

| Zona de la tarjeta | Información y acciones |
|---|---|
| Galería | Fotografías de la habitación ordenadas por posición. La primera sirve de portada. Al pulsar una fotografía, el visor se abre en esa misma imagen. |
| Información | Número, tipo, capacidad máxima, descripción general del tipo y descripción individual, cuando están disponibles. |
| Servicios y equipamiento | Servicios asignados a la habitación. Los destacados se muestran primero y se distinguen mediante el color y el grosor del texto. |
| Precio y reserva | Importe total de la estancia en euros, número de noches, ocupación solicitada y enlace **Reservar**. |

Por ejemplo, para dos huéspedes del 10 al 12 de enero de 2027, la habitación doble `201` cuesta **120,00 €** y una triple cuesta **160,00 €**. El precio se calcula por habitación y noche. La habitación se reserva completa aunque quede una plaza libre.

En móvil, la fotografía aparece encima de la información y del precio. A partir de 992 px, la tarjeta se distribuye en tres columnas. La galería admite navegación manual mediante flechas, indicadores y gestos táctiles. El visor ampliado permite utilizar también las flechas del teclado y se cierra con el botón de cierre, la tecla Escape o una pulsación fuera de la ventana.

Las fotografías de demostración se generaron con inteligencia artificial. Los recursos y sus rutas se describen en [Datos de prueba](03_SEEDERS.md). La presentación del catálogo se desarrolla en [Interfaz y maquetación](08_INTERFAZ_MAQUETACION.md).

### Paso al formulario de reserva

El enlace de reserva conserva las fechas y el número de huéspedes seleccionados. Consultar la disponibilidad no bloquea la habitación. El bloqueo comienza cuando se guarda una solicitud de reserva pendiente.

El proceso continúa en [Reserva desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 2. Cómo se obtiene el resultado

La ruta `GET /disponibilidad`, definida en `aplicacion/routes/web.php`, dirige la petición a `DisponibilidadController::index()`.

### Validación de los criterios de búsqueda

Si la petición contiene alguno de los parámetros de búsqueda, el controlador exige que los tres sean válidos.

| Parámetro | Reglas de validación |
|---|---|
| `entrada` | Obligatorio, formato `Y-m-d` y fecha igual o posterior al día actual según la configuración horaria de Laravel. |
| `salida` | Obligatorio, formato `Y-m-d` y fecha posterior a la entrada. |
| `huespedes` | Obligatorio, número entero igual o superior a uno. |

Si falla la validación, el formulario muestra los errores en español y recupera los valores introducidos mediante `old()`.

### Selección y filtrado de habitaciones

El controlador relaciona las tablas `rooms`, `establishments` y `room_types` mediante el Query Builder de Laravel.

La consulta filtra las habitaciones pertenecientes al establecimiento `hotel-restaurante-las-vegas` cuyo estado operativo sea `active` y cuya capacidad sea igual o superior a la ocupación solicitada.

La relación entre la habitación y su tipo comprueba también que ambos registros pertenezcan al mismo establecimiento.

Las habitaciones que superan estos filtros se ordenan siguiendo dos criterios.

1. Capacidad máxima ascendente.
2. Número de habitación ascendente en caso de igualdad de capacidad.

Este orden permite ofrecer primero las habitaciones que mejor se ajustan a la ocupación solicitada y conservar las de mayor capacidad como alternativas.

### Comprobación de disponibilidad y tarifas

Para cada habitación seleccionada se realizan las siguientes comprobaciones.

1. `RoomAvailabilityService::estaDisponible()` determina si alguna reserva bloquea las fechas solicitadas y comprueba el estado operativo de la habitación.
2. Si la habitación está ocupada, `posibleLiberacionPorCaducidad()` determina si el vencimiento de solicitudes pendientes podría dejar libre toda la estancia.
3. Para las habitaciones libres y las que podrían liberarse, `ReservationPriceCalculator::calculate()` comprueba que exista una tarifa inequívoca para cada noche.

Si falta una tarifa o coinciden varias para alguna noche, el controlador descarta esa habitación.

### Número de noches y precio total

El controlador convierte las fechas en objetos `DateTimeImmutable` y calcula una sola vez el número de noches, común a todas las habitaciones de la búsqueda.

```php
$numeroNoches = $primeraNoche->diff($fechaSalida)->days;
```

Para cada habitación libre, el controlador conserva en `$habitacion->precio_total` el importe devuelto por `ReservationPriceCalculator::calculate()` al comprobar las tarifas. Así, la tarjeta muestra el total de todas las noches, incluso si durante la estancia cambia el precio. Blade da formato al importe con dos decimales y el símbolo del euro.

La consulta de disponibilidad no fija el precio de la reserva. Si las tarifas se mantienen, el resumen del formulario debe mostrar el mismo importe que la tarjeta. El total se guarda en `reservations.total_price` al registrar la solicitud.

### Recuperación de fotografías y servicios

La consulta inicial obtiene `room_types.name` como `tipo`, `room_types.description` como `descripcion_general` y `rooms.description` como `descripcion_individual`. Los alias permiten distinguir las dos columnas llamadas `description`.

Una vez filtradas las habitaciones, el controlador extrae sus identificadores mediante `collect($disponibles)->pluck('id')`. Utiliza esos identificadores en dos consultas adicionales para el conjunto de resultados.

| Datos | Consulta | Orden |
|---|---|---|
| Fotografías | `room_images` filtrada por `room_id` mediante `whereIn()`. Recupera la ruta, el texto alternativo y la posición. | Posición ascendente dentro de cada habitación. |
| Servicios | `amenity_room` enlazada con `amenities` mediante `amenity_id` y filtrada por los identificadores de las habitaciones disponibles. | Nombre ascendente. Después se sitúan primero los servicios destacados. |

En ambas consultas, `groupBy('room_id')` se ejecuta después de `get()` y agrupa las filas en memoria. El controlador asigna a cada habitación sus colecciones `imagenes` y `servicios`. El número de consultas para estos dos recursos se mantiene aunque aumente el número de resultados. Las comprobaciones de disponibilidad y tarifas se realizan por separado.

El controlador marca como destacados el balcón, las vistas a la montaña, el aire acondicionado, el escritorio y el secador de pelo cuando están asignados a la habitación. La selección se basa en los nombres de los servicios.

Si una habitación carece de imágenes o servicios, recibe una colección vacía y sigue siendo reservable si cumple los demás requisitos. La vista muestra «Fotografía no disponible» cuando falta la galería y omite el listado de servicios si está vacío. Los controles de navegación solo aparecen cuando hay más de una fotografía.

### Presentación de los resultados

Después de una búsqueda válida, el controlador devuelve la vista `disponibilidad.blade.php` con las siguientes variables.

| Variable | Contenido |
|---|---|
| `$disponibles` | Habitaciones que cumplen todos los requisitos de la búsqueda. |
| `$numeroHuespedes` | Ocupación solicitada por el usuario. |
| `$numeroNoches` | Diferencia en días entre las fechas de entrada y salida. |
| `$reintentarDesde` | Primera fecha y hora de posible liberación cuando no existen resultados disponibles y hay solicitudes pendientes que podrían caducar. |

En la primera visita, `@isset($disponibles)` permite mostrar únicamente el formulario sin anunciar una búsqueda sin resultados.

### Qué reservas bloquean las fechas

Una reserva existente comparte alguna noche con la estancia solicitada cuando se cumplen las dos condiciones siguientes.

```text
check_out > entrada solicitada
check_in  < salida solicitada
```

Para la misma habitación y fechas solapadas se aplica esta regla.

| Situación de la reserva existente | ¿Bloquea la habitación? |
|---|---|
| `confirmed` | Sí, también en reservas antiguas sin fecha de caducidad. |
| `pending` con plazo de confirmación vigente | Sí, mientras `confirmation_expires_at` sea posterior a la hora actual. |
| `pending` cuyo plazo ha llegado o vencido | No. Desde el instante exacto de caducidad deja de bloquear. |
| `cancelled` | No. |

Si una solicitud caduca a las **18:10:00**, a las **18:09:59** todavía bloquea la habitación. Una nueva consulta a las **18:10:00** ya puede mostrarla, siempre que cumpla las demás condiciones. La fila puede seguir almacenada como `pending`: el servicio comprueba la fecha límite en cada búsqueda.

Las reglas de solapamiento, caducidad y cálculo del precio se detallan en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

## 3. Qué ve el huésped cuando no hay habitaciones

Ante una búsqueda válida sin resultados, la página muestra el mensaje **«No hay habitaciones disponibles para las fechas y el número de huéspedes seleccionados»**.

La indicación adicional depende de si alguna habitación con capacidad suficiente podría quedar libre durante toda la estancia.

| Situación | Indicación al huésped |
|---|---|
| Existe una habitación activa con capacidad suficiente, tarifas completas y únicamente bloqueada por solicitudes pendientes vigentes. | «Hay solicitudes pendientes de confirmación. Puedes volver a consultar la disponibilidad a partir de las …» |
| Todas las habitaciones compatibles tienen reservas confirmadas o se encuentran en mantenimiento. | «Prueba con otras fechas.» |
| Las habitaciones compatibles carecen de tarifas para alguna noche. | «Prueba con otras fechas.» |
| Ninguna habitación dispone de capacidad suficiente para la ocupación solicitada. | «Prueba con otras fechas.» |

Las habitaciones con capacidad insuficiente quedan excluidas del cálculo de posibles liberaciones, independientemente de las reservas que tengan asociadas.

### Cómo se elige la hora de reintento

Para **una misma habitación**, se toma la última caducidad de las solicitudes pendientes que se solapan con las fechas buscadas. Si una solicitud bloquea la primera noche hasta las 18:06 y otra bloquea la segunda hasta las 18:09, la primera hora útil para consultar esa habitación es **18:09**. Si además existe una reserva confirmada que ocupa cualquiera de las noches, se descarta esa habitación para el aviso.

Entre **varias habitaciones** que podrían liberarse, se elige la hora más temprana. Si la habitación 201 podría quedar libre a las 18:09 y la 202 a las 18:07, la página sugiere volver a consultar a las **18:07**.

La vista muestra la hora local del hotel (`Europe/Madrid`) con horas, minutos y segundos. El huésped puede repetir la búsqueda a partir de ese momento. La disponibilidad dependerá de lo ocurrido entretanto: si el otro huésped confirmó su solicitud dentro del plazo, la habitación seguirá ocupada.

## 4. Pruebas desde el navegador

Los apartados 4.1 a 4.3, 4.5 y 4.6 conservan ejemplos y capturas de la versión inicial. En aquel entorno, la reserva **n.º 4** ocupaba la habitación **201** del **15 al 17 de diciembre de 2026**. Las pruebas actuales de precios, galería y navegación utilizan el catálogo de nueve habitaciones y las tarifas de 2026 y 2027.

Para repetir las comprobaciones, utiliza fechas de entrada que sigan siendo válidas en el momento de la prueba. Los precios indicados presuponen que se mantienen las tarifas de demostración.

### 4.1. Búsqueda durante una estancia confirmada

**Entrada:** 15/12/2026 · **Salida:** 17/12/2026

La habitación 201 quedó fuera del resultado porque las noches solicitadas coincidían con las de la reserva confirmada. La página mostró «No hay habitaciones disponibles para estas fechas».

![Consulta del 15 al 17 de diciembre sin habitaciones disponibles](capturas/disponibilidad/disponibilidad-2.png)

### 4.2. Nueva entrada el día de salida

**Entrada:** 17/12/2026 · **Salida:** 19/12/2026

La búsqueda mostró «Habitación 201». La reserva anterior terminaba el día 17 y la nueva estancia comenzaba ese mismo día. Ambas eran compatibles porque no compartían ninguna noche.

La captura corresponde al momento en que la habitación todavía estaba libre para la segunda estancia.

![Habitación 201 disponible al comenzar la nueva estancia el día de salida de la anterior](capturas/disponibilidad/disponibilidad-3.png)

### 4.3. Entrada y salida en la misma fecha

**Entrada:** 17/12/2026 · **Salida:** 17/12/2026

El formulario mostró «La salida debe ser posterior a la entrada». Ambos campos conservaron el día 17, lo que permitió corregir la salida sin volver a introducir la entrada.

![Formulario con el 17 de diciembre en ambos campos y el error de fecha de salida](capturas/disponibilidad/disponibilidad-4.png)

### 4.4. Cambio de año y cobertura de tarifas

Se consultaron estancias para dos huéspedes con habitaciones libres y operativas. La tarifa de la doble es de 60 € por noche y la de la triple, de 80 €. El catálogo de demostración cubre hasta el 31 de diciembre de 2027, incluido.

| Entrada | Salida | Noches | Resultado observado |
|---|---|---:|---|
| 30/12/2026 | 02/01/2027 | 3 | Dos noches de 2026 y una de 2027. La doble cuesta 180,00 € y la triple, 240,00 €. |
| 31/12/2027 | 01/01/2028 | 1 | Se cobra únicamente la noche del 31 de diciembre. La doble cuesta 60,00 € y la triple, 80,00 €. |
| 31/12/2027 | 02/01/2028 | 2 | Falta la tarifa de la noche del 1 de enero de 2028. La búsqueda excluye las habitaciones afectadas. |

Los dos últimos casos difieren únicamente en la salida. El 1 de enero necesita tarifa cuando el huésped pasa esa noche en el establecimiento. Si sale ese mismo día, basta con la tarifa del 31 de diciembre. Una habitación con tarifas incompletas tampoco genera una hora de reintento.

### 4.5. Fecha mínima de entrada

La prueba se realizó el 03/12/2026. Se mantuvo la salida en el 04/12/2026 y se cambió únicamente la entrada.

| Entrada solicitada | Resultado observado |
|---|---|
| 02/12/2026, día anterior a la consulta | El formulario mostró «La fecha de entrada debe ser hoy o posterior.» |
| 03/12/2026, mismo día de la consulta | La aplicación aceptó las fechas y mostró el resultado de disponibilidad. |

### 4.6. Consulta según el número de huéspedes

Las comprobaciones de ocupación se realizaron con la habitación `201`, perteneciente al tipo Doble, con capacidad máxima para dos personas.

Para unas fechas con disponibilidad y tarifas completas, se modificó únicamente el número de huéspedes solicitado.

| Huéspedes | Resultado observado |
|---|---|
| 1 | La habitación 201 aparece disponible como alternativa de mayor capacidad. |
| 2 | La habitación 201 aparece disponible y su capacidad coincide con la ocupación solicitada. |
| 3 | La habitación 201 queda excluida de los resultados. |
| 0 | El navegador impide enviar el formulario por incumplir el valor mínimo. |
| 1,5 | El navegador impide enviar el formulario por requerir un número entero. |

![Habitación doble disponible para dos huéspedes](capturas/disponibilidad/disponibilidad-5.png)

Con el catálogo ampliado, una búsqueda para tres personas puede devolver las habitaciones triples aunque excluya la `201`. Para comprobar que ninguna de las nueve habitaciones tiene capacidad suficiente, se puede solicitar alojamiento para cuatro personas en una sola habitación.

![Búsqueda histórica sin resultados por capacidad insuficiente](capturas/disponibilidad/disponibilidad-6.png)

### 4.7. Conservación de los criterios de búsqueda

Al seleccionar una habitación mediante el enlace **Reservar**, la aplicación conserva las fechas de entrada y salida y el número de huéspedes solicitado.

El formulario de reserva muestra la ocupación dentro del resumen de la estancia. Al pulsar **Volver a la búsqueda**, se recuperan los tres parámetros originales, permitiendo seleccionar otra habitación o modificar los criterios sin volver a completar el formulario.

### 4.8. Coherencia del precio entre la tarjeta y el formulario

Para dos huéspedes del 10 al 13 de enero de 2027, se comparó el importe mostrado en los resultados con el resumen que aparece al pulsar **Reservar**. Se mantuvieron las tarifas y los criterios de búsqueda durante la comprobación.

| Habitación | Cálculo para tres noches | Tarjeta | Formulario |
|---|---|---:|---:|
| 201 · Doble | 3 × 60 € | 180,00 € | 180,00 € |
| 301 · Triple | 3 × 80 € | 240,00 € | 240,00 € |

En ambos casos se conservaron las fechas, la ocupación y el importe. La comprobación terminó antes de enviar la solicitud.

### 4.9. Galería y presentación de las habitaciones

Las comprobaciones manuales del catálogo incluyeron los siguientes casos.

| Acción | Resultado observado |
|---|---|
| Consultar las habitaciones para dos huéspedes del 10 al 12 de enero de 2027 | Las dobles aparecen antes que las triples. La tarjeta de la `201` muestra dos noches, dos huéspedes y 120,00 €. |
| Cambiar de fotografía en una tarjeta | Solo cambia la imagen de esa habitación. Los indicadores permiten seleccionar una fotografía concreta. |
| Abrir la segunda fotografía | El visor muestra la imagen seleccionada, el número de habitación y el contador correspondiente. |
| Recorrer el visor mediante botones, teclado o gestos táctiles | Las imágenes se desplazan dentro de la galería seleccionada y el contador se actualiza. |
| Cerrar el visor y abrir otra habitación | El visor presenta las imágenes de la nueva habitación. |
| Consultar el catálogo en móvil y escritorio | La tarjeta conserva la información, el precio y el acceso a la reserva en ambas distribuciones. |

El carrusel de las tarjetas y el del visor comparten la transición horizontal. La apertura y el cierre del visor también respetan la preferencia de movimiento reducido del dispositivo.

## 5. Pruebas automáticas de disponibilidad, capacidad y caducidad

`aplicacion/tests/Feature/DisponibilidadHabitacionTest.php` comprueba la disponibilidad en el servicio y los mensajes que recibe el huésped al consultar `/disponibilidad`.

| Grupo de pruebas | Qué se comprueba |
|---|---|
| Solicitudes pendientes | Una solicitud vigente bloquea la habitación. Una vencida y otra que caduca exactamente en el momento de la consulta permiten ofrecerla. |
| Reservas confirmadas | Siguen bloqueando aunque el plazo original haya vencido o la fecha de caducidad sea `NULL`. |
| Reservas canceladas | Dejan de bloquear incluso si la fecha límite original sigue en el futuro. |
| Búsqueda con la única habitación bloqueada por una pendiente | La lista queda vacía y se muestra la hora de reintento. En la prueba, la búsqueda se realiza a las 18:00:35 y la página indica las 18:10:35. |
| Búsqueda con la única habitación bloqueada por una confirmada | La lista queda vacía y se muestra «Prueba con otras fechas». La página omite la sugerencia de reintento. |

### Pruebas de capacidad y ocupación

`aplicacion/tests/Feature/CapacidadHabitacionTest.php` comprueba las reglas de ocupación durante la creación de reservas y el filtrado de habitaciones desde el navegador.

Las pruebas utilizan una habitación doble con capacidad para dos huéspedes y una tarifa de 60 € por noche.

| Caso | Comportamiento verificado |
|---|---|
| Reserva para un huésped | Se admite una ocupación inferior a la capacidad máxima. |
| Reserva para dos huéspedes | Se admite una ocupación igual a la capacidad máxima. |
| Reserva para tres huéspedes | Se rechaza la solicitud por superar la capacidad y no se inserta ninguna reserva. |
| Reserva para cero huéspedes | Se rechaza la solicitud por incumplir la ocupación mínima. |
| Búsqueda con capacidad insuficiente | La habitación queda excluida de los resultados. |
| Búsqueda con capacidad superior | La habitación permanece disponible como alternativa. |
| Priorización por capacidad | Las habitaciones de capacidad exacta aparecen antes que las de capacidad superior, aunque su número de habitación sea mayor. |
| Reintento con capacidad insuficiente | Una solicitud pendiente sobre una habitación incompatible no genera una sugerencia de reintento. |

Las reservas válidas para uno y dos huéspedes comprueban también que el precio de una estancia de dos noches permanece en 120 €.

### Ejecución de las pruebas

Desde `aplicacion/` ejecuta las pruebas de disponibilidad y caducidad con el siguiente comando.

```bash
./vendor/bin/sail artisan test --filter=DisponibilidadHabitacionTest
```

Para comprobar la capacidad y la ocupación, ejecuta la segunda clase de pruebas.

```bash
./vendor/bin/sail artisan test --filter=CapacidadHabitacionTest
```

La verificación del 14 de diciembre de 2026 registró 16 pruebas superadas entre ambas clases. Tras integrar el catálogo visual, la batería completa volvió a finalizar correctamente. Las comprobaciones de presentación, interacción con las galerías y comparación de importes entre pantallas se realizaron manualmente en el navegador.
