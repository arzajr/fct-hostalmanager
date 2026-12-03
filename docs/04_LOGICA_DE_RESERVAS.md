# Lógica de reservas de HostalManager

## 1. Cálculo del precio de una estancia

El servicio `App\Services\ReservationPriceCalculator`, en `aplicacion/app/Services/ReservationPriceCalculator.php`, calcula el importe de una estancia a partir del tipo de habitación y las fechas solicitadas. El método `calculate()` devuelve el total cuando todas las noches tienen un precio inequívoco. Al crear una reserva, `ReservationService::crear()` guarda el importe devuelto por `calculate()` en `reservations.total_price`. Así se conserva el precio confirmado para esa estancia aunque las tarifas cambien después.

### Fechas y tarifas

- La salida debe ser posterior a la entrada. Si es igual o anterior, el método lanza una `InvalidArgumentException`.
- Se cobra desde la noche de entrada hasta la noche anterior a la salida. Una reserva del 10 al 12 de diciembre comprende las noches del 10 y del 11.
- Para cada noche se consulta `room_rates` por `room_type_id`. Una tarifa está vigente si `valid_from <= fecha` y `fecha <= valid_until`. La última noche de vigencia está incluida.
- Si hay exactamente una tarifa vigente para la noche, `calculate()` suma su `price_per_night`. Si falta una tarifa o coinciden varias, lanza una `DomainException` cuyo mensaje identifica la fecha afectada. El método devuelve el total una vez comprobadas todas las noches de la estancia.

### Casos de referencia

| Entrada | Salida | Tarifas del tipo Doble | Resultado |
|---|---|---|---|
| 10/12/2026 | 12/12/2026 | 60 € ambas noches | 120 € |
| 31/12/2026 | 01/01/2027 | 60 € el 31 de diciembre | 60 € |
| 31/12/2026 | 02/01/2027 | 60 € el 31 de diciembre y 80 € el 1 de enero | 140 € |
| 31/12/2026 | 02/01/2027 | 60 € el 31 de diciembre y ninguna tarifa el 1 de enero | Error de tarifa ausente el 01/01/2027 |
| 31/12/2026 | 01/01/2027 | Dos tarifas vigentes el 31 de diciembre | Error de tarifas múltiples el 31/12/2026 |
| 10/12/2026 | 10/12/2026 | Tarifa anual de 60 € | Error de fechas |

La tarifa anual de 60 € procede de `RoomRateSeeder`. La tarifa de 80 € y la tarifa solapada se introdujeron temporalmente en Tinker para comprobar esos casos.


## 2. Detección de solapamientos entre reservas

El servicio `App\Services\RoomAvailabilityService`, en `aplicacion/app/Services/RoomAvailabilityService.php`, comprueba si una estancia propuesta comparte alguna noche con una reserva pendiente o confirmada de la misma habitación física.

El método `haySolapamiento()` recibe el identificador de la habitación y las fechas de entrada y salida, que deben llegar validadas en formato `Y-m-d`. Si la salida es igual o anterior a la entrada, lanza una `InvalidArgumentException` con el mensaje «La salida debe ser posterior a la entrada».

### Qué reservas bloquean una habitación

Para un intervalo válido, el método consulta `reservations` por `room_id` y considera los estados `pending` y `confirmed`. Las reservas `cancelled` quedan fuera de la consulta.

Hay solapamiento cuando se cumplen **las dos condiciones**:

- `check_out > entradaNueva`: la reserva existente termina después de la nueva entrada.
- `check_in < salidaNueva`: la reserva existente empieza antes de la nueva salida.

Las comparaciones son estrictas porque la noche de salida queda fuera de la estancia. Por ejemplo, una reserva del 10 al 12 de diciembre ocupa las noches del 10 y del 11. Otro huésped puede salir el día 10 o entrar el día 12 sin compartir ninguna de esas noches.

### Interpretación del resultado

`true` indica que existe al menos una reserva que bloquea alguna de las noches solicitadas. `false` indica que ninguna reserva de esa habitación bloquea esas noches. El estado operativo de la habitación y la cobertura de tarifas son comprobaciones independientes.

### Casos de referencia

Las fechas de la tabla corresponden a diciembre de 2026. Las pruebas se realizaron con la habitación `201` del Hotel Restaurante Las Vegas.

| Reserva existente | Entrada solicitada | Salida solicitada | Resultado |
|---|---|---|---|
| Sin reservas | 10 dic. | 12 dic. | `false` |
| Del 10 al 12, `confirmed` | 11 dic. | 13 dic. | `true` · Comparten la noche del 11 |
| Del 10 al 12, `confirmed` | 12 dic. | 14 dic. | `false` · La nueva entrada coincide con la salida existente |
| Del 10 al 12, `confirmed` | 8 dic. | 10 dic. | `false` · La nueva salida coincide con la entrada existente |
| Del 10 al 12, `pending` | 11 dic. | 13 dic. | `true` · La reserva pendiente bloquea la noche del 11 |
| Del 10 al 12, `cancelled` | 11 dic. | 13 dic. | `false` · La reserva cancelada deja libre la noche del 11 |
| Cualquier estado | 10 dic. | 10 dic. | `InvalidArgumentException` · Estancia de cero noches |
| Cualquier estado | 12 dic. | 10 dic. | `InvalidArgumentException` · Salida anterior a la entrada |


## 3. Disponibilidad de una habitación
El método `RoomAvailabilityService::estaDisponible()` recibe el ID interno de la habitación y las fechas de entrada y salida en formato `Y-m-d`. La salida debe ser posterior a la entrada. El día de salida queda libre para otra estancia.

El método llama a `haySolapamiento()`. Si una reserva `pending` o `confirmed` de esa habitación comparte al menos una noche con la estancia solicitada, devuelve `false`. Si las fechas están libres, comprueba en `rooms` que existe una habitación con ese ID y con `operational_status` igual a `active`. Una habitación en `maintenance` queda fuera de la disponibilidad aunque todas las noches estén libres.

Para ofrecer una habitación en la búsqueda, `DisponibilidadController::index()` combina dos comprobaciones. Primero llama a `estaDisponible()` para verificar que la habitación está activa y que las fechas están libres. Después llama a `ReservationPriceCalculator::calculate()` con el `room_type_id` y las fechas solicitadas. Si el cálculo lanza una `DomainException`, el controlador omite esa habitación y continúa con la siguiente. Así, cada habitación que aparece en los resultados tiene un precio calculable para toda la estancia.

### Casos de referencia

Prueba en Tinker con la habitación `201` del Hotel Restaurante Las Vegas,
con entrada el 15/12/2026 y salida el 17/12/2026.

| Estado de la habitación | `haySolapamiento()` | `estaDisponible()` |
|---|---|---|
| `active` | `false` | `true` |
| `maintenance` | `false` | `false` |

## 4. Creación y confirmación de una reserva

El servicio `App\Services\ReservationService`, en `aplicacion/app/Services/ReservationService.php`, crea una reserva confirmada cuando la habitación está disponible y existe una tarifa inequívoca para cada noche de la estancia.

El método `crear()` recibe, en este orden, el ID de un huésped existente, el ID interno de la habitación y las fechas de entrada y salida. Las fechas deben llegar validadas en formato `Y-m-d` y la salida debe ser posterior a la entrada. Si la operación se completa, el método devuelve el ID de la reserva creada.

### Comprobaciones y guardado

La operación se ejecuta dentro de `DB::transaction()` y sigue este orden:

1. Busca la habitación en `rooms` por su ID y bloquea esa fila con `lockForUpdate()`. Si la habitación no existe, lanza una `RuntimeException`.
2. Llama a `RoomAvailabilityService::estaDisponible()` con el ID de la habitación y las fechas solicitadas. Si la habitación está en mantenimiento o tiene una reserva que bloquea alguna de las noches, lanza una `RuntimeException` con el mensaje «La habitación no está disponible para esas fechas.».
3. Vuelve a calcular el precio mediante `ReservationPriceCalculator::calculate()`, usando el `room_type_id` de la habitación y las fechas solicitadas. Si alguna noche carece de tarifa o tiene varias tarifas vigentes, se propaga la `DomainException` y la ejecución se detiene antes de insertar la reserva. Si el cálculo se completa, el importe obtenido en este paso es el que se guarda en `total_price`.
4. Inserta la reserva en `reservations` con el huésped, la habitación, las fechas, el estado `confirmed` y el importe calculado en `total_price`. Obtiene el ID de la nueva fila mediante `insertGetId()`.

### Transacción y bloqueo de la habitación

El bloqueo se adquiere antes de consultar la disponibilidad. Si dos solicitudes usan `crear()` para reservar la misma habitación, la segunda espera a que termine la transacción de la primera. Si la primera confirma una estancia que coincide con las fechas de la segunda, la segunda detecta el solapamiento al comprobar la disponibilidad.

La base de datos también exige que `guest_id` corresponda a un huésped existente. Si el ID no existe, la clave foránea `reservations_guest_id_foreign` impide la inserción. Si se produce una excepción durante la operación, la transacción se revierte.

### Casos de referencia

Las siguientes pruebas se realizaron en Tinker con la habitación `201` del Hotel Restaurante Las Vegas (`room_id = 1`), con entrada el 15/12/2026 y salida el 17/12/2026. La estancia comprende las noches del 15 y del 16, ambas con una tarifa de 60 €.

| Condiciones de la prueba | Resultado observado |
|---|---|
| Habitación disponible y `guest_id = 2` inexistente | MariaDB rechazó la inserción por la clave foránea del huésped (error `1452`). |
| Habitación disponible y Ana Prueba como huésped (`guest_id = 3`) | `crear()` devolvió `4`. La reserva se guardó con `status = confirmed` y `total_price = 120.00`. |
| Segunda solicitud para la misma habitación y fechas, después de confirmar la reserva `4` | `crear()` lanzó la excepción de habitación no disponible. El recuento final fue de una reserva confirmada para esa habitación y esa estancia. |