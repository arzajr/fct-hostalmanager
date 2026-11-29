# Lógica de reservas de HostalManager

## 1. Cálculo del precio de una estancia

El servicio `App\Services\ReservationPriceCalculator`, en `aplicacion/app/Services/ReservationPriceCalculator.php`, calcula el importe de una estancia a partir del tipo de habitación y las fechas solicitadas. El método `calculate()` devuelve el total cuando todas las noches tienen un precio inequívoco. Su integración con el guardado de `reservations.total_price` está pendiente.

### Fechas y tarifas

- La salida debe ser posterior a la entrada. Si es igual o anterior, el método lanza una `InvalidArgumentException`.
- Se cobra desde la noche de entrada hasta la noche anterior a la salida. Una reserva del 10 al 12 de diciembre comprende las noches del 10 y del 11.
- Para cada noche se consulta `room_rates` por `room_type_id`. Una tarifa está vigente si `valid_from <= fecha` y `fecha <= valid_until`. La última noche de vigencia está incluida.
- Si hay exactamente una tarifa, se suma su `price_per_night`. Si falta o coinciden varias, el método lanza una `RuntimeException` con la fecha afectada. El total solo se devuelve al completar la estancia.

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
