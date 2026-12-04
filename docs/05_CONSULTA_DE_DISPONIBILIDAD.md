# Consulta de disponibilidad de habitaciones

## 1. Consulta desde el navegador

Al abrir la portada (`/`), el navegador redirige a `/disponibilidad`, donde el visitante puede iniciar la búsqueda sin iniciar sesión.

La página `/disponibilidad` permite consultar qué habitaciones del Hotel Restaurante Las Vegas se pueden reservar entre dos fechas. Para aparecer en los resultados, una habitación debe estar activa, tener libres todas las noches solicitadas y contar con exactamente una tarifa vigente para cada noche. Al abrirla por primera vez, se muestra un formulario con los campos **Entrada** y **Salida** vacíos.

![Formulario de disponibilidad con los campos Entrada y Salida vacíos](capturas/disponibilidad/disponibilidad-1.png "Página de consulta de disponibilidad")

Al pulsar **Buscar**, el navegador envía las fechas mediante una petición GET. Por ejemplo, una consulta del 17 al 19 de diciembre de 2026 genera la dirección `/disponibilidad?entrada=2026-12-17&salida=2026-12-19`.

El formulario conserva las fechas seleccionadas y muestra las habitaciones libres. Cada resultado incluye el número de habitación y un enlace **Reservar**, que abre el formulario de reserva con la entrada y la salida elegidas. Si ninguna habitación está disponible, aparece el mensaje «No hay habitaciones disponibles para estas fechas.».

El proceso continúa en [Reserva desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 2. Funcionamiento

La ruta `GET /disponibilidad`, definida en `aplicacion/routes/web.php`, dirige la petición al método `index()` de `DisponibilidadController`.

1. **Validación de las fechas.** Si la petición incluye `entrada` o `salida`, el controlador exige ambos campos en formato `Y-m-d`. La entrada puede ser hoy o una fecha posterior (`after_or_equal:today`) y la salida debe ser posterior a la entrada (`after:entrada`). Si la validación falla, el formulario muestra el mensaje en español y recupera las fechas introducidas mediante `old()`.
2. **Selección de las habitaciones.** El controlador relaciona `rooms` con `establishments`, filtra por el `slug` `hotel-restaurante-las-vegas` y obtiene las habitaciones ordenadas por número. Recupera `rooms.id` y `rooms.number` para identificar cada habitación, y `rooms.room_type_id` para consultar las tarifas de su tipo.
3. **Estado y ocupación.** Para cada habitación, el controlador llama a `RoomAvailabilityService::estaDisponible()` con su ID y las fechas validadas. Si la habitación está activa y ninguna reserva `pending` o `confirmed` se solapa con la estancia, pasa a comprobar las tarifas.
4. **Cobertura de tarifas.** El controlador llama a `ReservationPriceCalculator::calculate()` con el tipo de habitación y las fechas. Si falta una tarifa o coinciden varias para alguna noche, captura la `DomainException`, descarta esa habitación y continúa con la siguiente. Si el cálculo se completa, incorpora la habitación a `$disponibles`.
5. **Presentación del resultado.** El controlador entrega `$disponibles` a `aplicacion/resources/views/disponibilidad.blade.php`. La vista utiliza `@isset($disponibles)` para distinguir la primera visita de una búsqueda completada. Por cada resultado, muestra el número de habitación y utiliza su ID para construir el enlace **Reservar**. Si la lista está vacía, muestra «No hay habitaciones disponibles para estas fechas.».

Las reglas de solapamiento, estado operativo y cálculo del precio por noche se describen en [Lógica de reservas](04_LOGICA_DE_RESERVAS.md).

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

### 3.4. Estancia con una noche sin tarifa

**Entrada:** 30/12/2026 · **Salida:** 02/01/2027

La estancia comprendía tres noches: el 30 y el 31 de diciembre y el 1 de enero. La tarifa del tipo Doble cubría las dos noches de diciembre, pero faltaba una tarifa para la noche del 1 de enero. El 2 de enero era el día de salida.

Al pulsar **Buscar**, la habitación **201** quedó fuera de los resultados y la página mostró «No hay habitaciones disponibles para estas fechas.».

### 3.5. Fecha mínima de entrada

La prueba se realizó el 03/12/2026. Se mantuvo la salida en el 04/12/2026 y se cambió únicamente la entrada.

| Entrada | Resultado observado |
|---|---|
| 02/12/2026, día anterior a la consulta | El formulario mostró «La fecha de entrada debe ser hoy o posterior.». |
| 03/12/2026, mismo día de la consulta | La aplicación aceptó las fechas y mostró el resultado de disponibilidad. |