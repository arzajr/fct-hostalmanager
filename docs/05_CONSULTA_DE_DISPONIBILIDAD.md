# Consulta de disponibilidad de habitaciones

## 1. Consulta desde el navegador

La página `/disponibilidad` permite consultar qué habitaciones del Hotel Restaurante Las Vegas están libres entre dos fechas. Al abrirla por primera vez, se muestra un formulario con los campos **Entrada** y **Salida** vacíos.

![Formulario de disponibilidad con los campos Entrada y Salida vacíos](capturas/disponibilidad/disponibilidad-1.png "Página de consulta de disponibilidad")

Al pulsar **Buscar**, el navegador envía las fechas mediante una petición GET. Por ejemplo, una consulta del 17 al 19 de diciembre de 2026 genera la dirección `/disponibilidad?entrada=2026-12-17&salida=2026-12-19`.

El formulario conserva las fechas seleccionadas y muestra las habitaciones libres. Cada resultado incluye el número de habitación y un enlace **Reservar**, que abre el formulario de reserva con la entrada y la salida elegidas. Si ninguna habitación está disponible, aparece el mensaje «No hay habitaciones disponibles para estas fechas.».

El proceso continúa en [Reserva desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 2. Funcionamiento

La ruta `GET /disponibilidad`, definida en `aplicacion/routes/web.php`, dirige la petición al método `index()` de `DisponibilidadController`.

1. **Validación de las fechas.** Si la petición incluye `entrada` o `salida`, el controlador exige ambos campos, comprueba que tengan el formato `Y-m-d` y que la salida sea posterior a la entrada. Si falla la validación, la vista muestra el mensaje de error y utiliza `old()` para conservar los valores introducidos.
2. **Selección de las habitaciones.** El controlador relaciona `rooms` con `establishments`, selecciona el establecimiento cuyo `slug` es `hotel-restaurante-las-vegas` y obtiene sus habitaciones ordenadas por número.
3. **Comprobación de disponibilidad.** Para cada habitación, el controlador llama a `RoomAvailabilityService::estaDisponible()` con su ID y las fechas validadas. Si el servicio devuelve `true`, incorpora la habitación a `$disponibles` con sus campos `id` y `number`. La vista utiliza `number` para mostrar «Habitación 201» e `id` para construir el enlace **Reservar**.
4. **Presentación del resultado.** El controlador entrega la lista `$disponibles` a `aplicacion/resources/views/disponibilidad.blade.php`. La vista utiliza `@isset($disponibles)` para distinguir la primera visita de una búsqueda completada. El mensaje de que no hay habitaciones libres solo aparece después de consultar unas fechas válidas.

Las reglas que utiliza el servicio para determinar si una habitación está libre se describen en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

## 3. Pruebas desde el navegador

**Condición de partida.** La reserva **4** estaba confirmada para la habitación **201** del **15 al 17 de diciembre de 2026**. Ocupaba las noches del 15 y del 16. El día 17 era la fecha de salida.

### 3.1. Búsqueda durante una estancia confirmada

**Entrada:** 15/12/2026 · **Salida:** 17/12/2026

Al pulsar **Buscar**, la página mostró «No hay habitaciones disponibles para estas fechas.». La habitación **201** quedó fuera del resultado porque las noches solicitadas coincidían con las de la reserva 4.

![Consulta del 15 al 17 de diciembre con el mensaje de que no hay habitaciones disponibles](capturas/disponibilidad/disponibilidad-2.png "Búsqueda durante la estancia confirmada")

### 3.2. Nueva entrada el día de salida

**Entrada:** 17/12/2026 · **Salida:** 19/12/2026

La lista de resultados mostró «Habitación 201». La nueva estancia comenzaba el mismo día en que terminaba la reserva 4. Ambas estancias eran compatibles porque no compartían ninguna noche.

Esta captura corresponde al momento anterior a la confirmación de la reserva del 17 al 19 de diciembre. Una vez confirmada esa estancia desde el navegador, la habitación 201 dejó de aparecer para esas fechas.

![Consulta del 17 al 19 de diciembre con la habitación 201 en la lista de disponibles](capturas/disponibilidad/disponibilidad-3.png "Habitación 201 disponible el día de salida de la reserva anterior")

### 3.3. Entrada y salida en la misma fecha

**Entrada:** 17/12/2026 · **Salida:** 17/12/2026

Al pulsar **Buscar**, la página mostró el mensaje «La salida debe ser posterior a la entrada.». Ambos campos conservaron el día 17, lo que permitió corregir la salida sin volver a introducir la entrada.

![Formulario con el 17 de diciembre en ambos campos y el error de que la salida debe ser posterior a la entrada](capturas/disponibilidad/disponibilidad-4.png "Validación de entrada y salida en la misma fecha")