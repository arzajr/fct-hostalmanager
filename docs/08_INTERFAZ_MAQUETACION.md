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

## 3. Formulario de reserva

**Vista:** `aplicacion/resources/views/reservas/create.blade.php`

El huésped accede desde el botón «Reservar» de una habitación disponible. La pantalla «Tus datos» mantiene la cabecera del establecimiento y reúne el formulario y el resumen de la estancia en una sola página.

### Datos del huésped

Nombre, apellidos, correo electrónico y teléfono se presentan en una columna en móvil. A partir de 768 px se distribuyen en dos columnas, con nombre y apellidos en la primera fila y los datos de contacto en la segunda.

Cada campo tiene una etiqueta visible. Si Laravel detecta un error, la vista recupera los valores introducidos y muestra el mensaje junto al campo correspondiente. Si el error afecta a las fechas, un aviso incluye un enlace para corregirlas en la búsqueda.

### Resumen y acciones

Antes de confirmar, una tarjeta blanca muestra el número de habitación, las fechas de entrada y salida en formato `dd/mm/aaaa` y el precio total en euros. Las etiquetas se alinean a la izquierda y los valores a la derecha para facilitar la lectura en móvil.

- **Confirmar reserva** es la acción principal. El botón tiene fondo Azul Hostal y envía el formulario.
- **Volver a la búsqueda** es la acción secundaria. El enlace tiene fondo blanco y borde azul, y recupera la consulta con las fechas seleccionadas.

El funcionamiento del envío y la confirmación se explica en [Reserva de una habitación desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 4. Acceso de recepción

**Ruta:** `/login`  
**Vista:** `aplicacion/resources/views/auth/login.blade.php`

La cabecera identifica la aplicación como HostalManager. Debajo, una tarjeta con el título «Acceso de recepción» reúne los campos de correo electrónico y contraseña y el botón «Iniciar sesión». En móvil aprovecha el ancho disponible y, en pantallas mayores, se centra y reduce su anchura. Los campos permanecen en una columna.

Cuando falla el acceso, el formulario muestra el mensaje en un aviso rojo sin viñetas. Conserva el correo introducido y deja vacía la contraseña. Tras identificarse correctamente, el personal accede al panel de reservas de su establecimiento.

## 5. Panel de reservas de recepción

**Ruta:** `/panel/reservas`  
**Vista:** `aplicacion/resources/views/panel/reservas/index.blade.php`

Recepción consulta las reservas de su establecimiento mediante tarjetas. La parte superior de cada tarjeta identifica la reserva por su número, muestra el estado en castellano y destaca el nombre del huésped y la habitación. Debajo aparecen la entrada y la salida en formato `dd/mm/aaaa`, el precio total en euros y los enlaces de teléfono y correo electrónico.

En móvil se muestra una tarjeta por fila. A partir de 992 px se muestran dos. Cuando el establecimiento no tiene reservas, el panel presenta el mensaje «Todavía no hay reservas en este establecimiento».

Las reservas pendientes y confirmadas incluyen la acción «Cancelar reserva». Tras la cancelación, el panel muestra un mensaje de confirmación y la tarjeta queda identificada como «Cancelada». Desde «Ver habitaciones», recepción puede pasar a la gestión de las habitaciones de su establecimiento.

## 6. Panel de habitaciones de recepción

**Ruta:** `/panel/habitaciones`  
**Vista:** `aplicacion/resources/views/panel/habitaciones/index.blade.php`

Cada tarjeta muestra el número de habitación, el tipo y el estado operativo. En móvil se presenta una tarjeta por fila. A partir de 992 px se distribuyen en dos columnas.

Una habitación activa muestra la etiqueta verde «Activa» y el botón «Poner en mantenimiento». Una habitación en mantenimiento muestra la etiqueta ámbar «En mantenimiento» y el botón «Volver a activar». Tras un cambio correcto, recepción ve la confirmación y la tarjeta refleja el nuevo estado.

El estado operativo indica si la habitación está habilitada para admitir reservas. La disponibilidad para una estancia concreta depende también de las fechas solicitadas.

El enlace «Ver reservas» permite regresar al listado de reservas del establecimiento. Si el establecimiento carece de habitaciones, el panel muestra un mensaje informativo.