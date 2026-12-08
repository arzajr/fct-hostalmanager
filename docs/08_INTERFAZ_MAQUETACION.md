# Interfaz y maquetación de HostalManager

## 1. Criterios comunes

HostalManager sigue una estrategia *mobile first*. La distribución inicial está pensada para que el huésped pueda completar la reserva desde un teléfono. Cuando hay más espacio, los campos relacionados pueden compartir fila. El panel de recepción seguirá el mismo criterio.

Las vistas utilizan Blade para generar el HTML y Bootstrap 5.3 para distribuir los elementos y dar formato a formularios, botones, tarjetas y avisos. Vite compila la hoja `aplicacion/resources/css/hostalmanager.css`, que importa Bootstrap y reúne los ajustes propios del proyecto. Cada vista que la utiliza la carga mediante `@vite('resources/css/hostalmanager.css')`.

## 2. Consulta de disponibilidad

**Ruta:** `/disponibilidad`  
**Vista:** `aplicacion/resources/views/disponibilidad.blade.php`

### Relación con la maqueta

La vista reúne las pantallas «Busca tu habitación» y «Habitaciones disponibles» de la maqueta inicial. El huésped elige las fechas y consulta las habitaciones debajo del mismo formulario. Si desea probar otra estancia, puede modificar las fechas desde esa página.

La cabecera identifica al Hotel Restaurante Las Vegas. El título «Busca tu habitación» presenta la acción principal. Tras la búsqueda, la sección de resultados muestra las fechas consultadas y una tarjeta por habitación. El enlace «Reservar» abre el formulario de la habitación elegida y conserva la entrada y la salida.

### Distribución según el ancho

| Elemento | En móvil | Desde 768 px |
|---|---|---|
| Contenido principal | Ocupa el ancho disponible con espacio a ambos lados. | Se centra y su anchura queda limitada mediante `container-md`. |
| Entrada y salida | Cada etiqueta aparece sobre su campo. Las fechas se apilan en una columna. | Las dos fechas comparten fila y cada una ocupa la mitad del ancho. |
| Botón de búsqueda | Ocupa todo el ancho del formulario. | Ocupa una fila completa debajo de las fechas. |

### Estilos y mensajes

El fondo gris claro (`#F8F9FA`) distingue la zona de consulta de la cabecera y las tarjetas blancas. Los botones «Buscar habitaciones» y «Reservar» utilizan el Azul Hostal (`#1E3A5F`). Los campos de fecha y los botones principales tienen una altura mínima de 44 px para facilitar su uso táctil.

Los errores de validación se muestran junto al formulario en un aviso rojo sin viñetas. Una búsqueda válida sin habitaciones disponibles muestra un mensaje neutro que invita a cambiar las fechas. La confirmación de reserva se presenta en verde y los avisos de reserva, en ámbar.

El funcionamiento de la búsqueda se detalla en [Consulta de disponibilidad de habitaciones](05_CONSULTA_DE_DISPONIBILIDAD.md).