# Interfaz y maquetación de HostalManager

## 1. Criterios comunes de diseño

HostalManager sigue una estrategia de diseño *Mobile First*. La distribución inicial está pensada para que tanto el huésped como el personal de recepción puedan utilizar la aplicación desde un teléfono móvil. Cuando aumenta el espacio disponible, los campos relacionados y las tarjetas se distribuyen en varias columnas.

La interfaz distingue dos áreas principales:

- **Área pública.** Permite consultar la disponibilidad, solicitar una habitación y confirmar la reserva mediante el correo electrónico.
- **Área privada.** Permite al personal autenticado consultar y cancelar reservas y gestionar el estado operativo de las habitaciones de su establecimiento.

### 1.1. Tecnologías utilizadas

| Tecnología | Finalidad |
|---|---|
| HTML5 | Estructura semántica de las páginas y formularios. |
| Blade | Generación dinámica de las vistas, mensajes y datos procedentes del servidor. |
| Bootstrap 5.3 | Distribución adaptable, formularios, botones, tarjetas, etiquetas y avisos. |
| CSS3 | Personalización de los componentes y aplicación de los estilos propios del proyecto. |
| Vite | Procesamiento y carga de los recursos de la interfaz. |

La hoja de estilos compartida se encuentra en:

`aplicacion/resources/css/hostalmanager.css`

Este archivo importa Bootstrap y reúne los ajustes visuales propios de HostalManager. Las vistas web cargan la hoja de estilos mediante la directiva de Blade `@vite('resources/css/hostalmanager.css')`.

### 1.2. Colores y componentes compartidos

La interfaz utiliza una paleta común para mantener la coherencia visual entre las distintas pantallas.

| Elemento | Color | Aplicación |
|---|---|---|
| Azul Hostal | `#1E3A5F` | Botones principales, bordes y acciones destacadas. |
| Azul oscuro | `#17304E` | Estado de los botones principales al pasar el cursor. |
| Azul activo | `#12263E` | Estado de los botones principales al pulsarlos. |
| Gris claro | `#F8F9FA` | Fondo de la consulta de disponibilidad y otras zonas de la interfaz. |
| Gris oscuro | `#1F2937` | Texto de la página de disponibilidad. |
| Blanco | `#FFFFFF` | Cabeceras, tarjetas y fondo de los botones secundarios. |

Los botones principales utilizan la clase `.btn-primary`, personalizada mediante las variables CSS de Bootstrap.

Los enlaces de navegación secundaria utilizan la clase propia `.btn-volver`, con fondo blanco, borde azul y texto en Azul Hostal.

Los campos de fecha, los botones principales y los enlaces con `.btn-volver` tienen una altura mínima de 44 píxeles para facilitar la interacción desde dispositivos táctiles.

### 1.3. Diseño adaptable

La distribución se adapta al espacio disponible mediante el sistema de rejilla de Bootstrap.

| Elemento | Pantallas pequeñas | Desde 768 px | Desde 992 px |
|---|---|---|---|
| Fechas de búsqueda | Una columna | Dos columnas | Dos columnas |
| Datos del huésped | Una columna | Dos columnas | Dos columnas |
| Formulario de acceso | Una columna | Una columna centrada | Anchura reducida y centrada |
| Tarjetas de reservas | Una por fila | Una por fila | Dos por fila |
| Tarjetas de habitaciones | Una por fila | Una por fila | Dos por fila |

Esta distribución permite consultar la información desde una pantalla estrecha sin depender de tablas con desplazamiento horizontal.

### 1.4. Accesibilidad y usabilidad

La interfaz incorpora criterios de accesibilidad orientados a facilitar la navegación mediante teclado, la lectura del contenido y la identificación de errores.

- Declaración del idioma de las páginas mediante `lang="es"`.
- Uso de elementos semánticos como `header`, `main`, `section` y `article`.
- Organización del contenido mediante encabezados jerárquicos.
- Etiquetas visibles asociadas a los campos mediante `label` y `for`.
- Uso de botones para ejecutar acciones y enlaces para navegar entre páginas.
- Indicadores visuales de foco en los elementos interactivos.
- Mensajes de validación en español.
- Conservación de los datos introducidos cuando falla la validación del formulario.
- Identificación de estados mediante texto y color.
- Uso de `role="alert"` y `role="status"` en los mensajes correspondientes.
- Uso de la clase `visually-hidden` para proporcionar información adicional a los lectores de pantalla.

Por ejemplo, los enlaces «Reservar» incluyen el número de habitación mediante texto visualmente oculto. Esto permite distinguir el destino de cada enlace cuando se utiliza un lector de pantalla.

La conformidad completa con las pautas WCAG AA requiere una evaluación específica del conjunto de la aplicación.

## 2. Consulta de disponibilidad

**Ruta:** `/disponibilidad`  
**Vista:** `aplicacion/resources/views/disponibilidad.blade.php`

### 2.1. Relación con la maqueta inicial

La vista reúne las pantallas «Busca tu habitación» y «Habitaciones disponibles» de la maqueta inicial.

El huésped selecciona las fechas y consulta los resultados debajo del mismo formulario. Si desea modificar la estancia, puede cambiar las fechas directamente desde esa página.

La cabecera identifica al Hotel Restaurante Las Vegas. El título «Busca tu habitación» presenta la acción principal.

### 2.2. Formulario de búsqueda

El formulario contiene tres elementos principales:

- Fecha de entrada.
- Fecha de salida.
- Botón «Buscar habitaciones».

Los campos de fecha utilizan controles HTML de tipo `date`, lo que permite utilizar el selector de fechas disponible en el navegador o dispositivo.

En móvil, los campos aparecen uno debajo del otro. A partir de 768 px, comparten una fila y ocupan la mitad del ancho disponible. El botón de búsqueda mantiene el ancho completo.

Cuando se realiza una consulta, el formulario conserva las fechas seleccionadas.

### 2.3. Presentación de resultados

La sección «Habitaciones disponibles» muestra las fechas consultadas en formato `dd/mm/aaaa` y una tarjeta por cada habitación que cumple las condiciones de disponibilidad y cobertura de tarifas.

Cada tarjeta incluye:

- Número de habitación.
- Enlace «Reservar».
- Información adicional para lectores de pantalla que identifica la habitación seleccionada.

El enlace abre el formulario de reserva conservando las fechas de entrada y salida.

### 2.4. Mensajes de disponibilidad

La interfaz adapta el mensaje al resultado de la búsqueda.

| Situación | Información mostrada |
|---|---|
| Primera visita | Formulario de búsqueda sin resultados previos. |
| Fechas incorrectas | Aviso de error con las indicaciones necesarias para corregirlas. |
| Habitaciones disponibles | Listado de habitaciones que pueden solicitarse. |
| Sin disponibilidad y sin solicitudes pendientes que puedan liberar una habitación | Mensaje que invita a probar con otras fechas. |
| Sin disponibilidad y con solicitudes pendientes que podrían caducar | Mensaje que indica cuándo volver a consultar. |

Cuando una habitación podría quedar libre al vencer el plazo de confirmación, el huésped recibe un aviso similar al siguiente:

> No hay habitaciones disponibles para estas fechas. Hay solicitudes pendientes de confirmación. Puedes volver a consultar la disponibilidad a partir de las 18:10:35.

La hora se presenta en el horario local del establecimiento (`Europe/Madrid`), incluyendo horas, minutos y segundos.

La sugerencia permite al huésped conocer cuándo merece la pena repetir la búsqueda. La disponibilidad definitiva dependerá de si las solicitudes pendientes se han confirmado durante ese intervalo.

El funcionamiento de la búsqueda se detalla en [Consulta de disponibilidad de habitaciones](05_CONSULTA_DE_DISPONIBILIDAD.md).

## 3. Formulario de solicitud de reserva

**Ruta:** `/habitaciones/{habitacionId}/reservar`  
**Vista:** `aplicacion/resources/views/reservas/create.blade.php`

El huésped accede desde el enlace «Reservar» de una habitación disponible. La pantalla «Tus datos» mantiene la cabecera del establecimiento y reúne el formulario y el resumen de la estancia en una sola página.

### 3.1. Datos del huésped

El formulario solicita los siguientes datos:

| Campo | Información solicitada |
|---|---|
| Nombre | Nombre del huésped. |
| Apellidos | Apellidos del huésped. |
| Correo electrónico | Dirección a la que se enviará el enlace de confirmación. |
| Teléfono | Número de contacto para la gestión de la estancia. |

En móvil, los cuatro campos se presentan en una columna. A partir de 768 px, se distribuyen en dos columnas, con el nombre y los apellidos en la primera fila y los datos de contacto en la segunda.

Cada campo dispone de una etiqueta visible. Si Laravel detecta un error, la vista recupera los valores introducidos y presenta el mensaje junto al campo correspondiente.

Cuando el error afecta a las fechas, se muestra un aviso y un enlace para corregirlas desde la búsqueda.

### 3.2. Resumen de la estancia

Una tarjeta blanca situada debajo de los datos del huésped muestra la información de la estancia seleccionada.

| Dato | Formato de presentación |
|---|---|
| Habitación | Número de habitación. |
| Entrada | `dd/mm/aaaa` |
| Salida | `dd/mm/aaaa` |
| Precio total | Importe en euros con dos decimales. |

Las etiquetas se alinean a la izquierda y los valores a la derecha. El importe total se destaca mediante un mayor grosor de la tipografía.

### 3.3. Verificación y acciones

Cuando Cloudflare Turnstile está activo, el componente de verificación aparece entre el resumen de la estancia y el botón de envío.

Los errores relacionados con la verificación se presentan dentro del formulario y permiten repetir el intento conservando los datos introducidos.

La pantalla dispone de dos acciones principales:

- **Confirmar reserva.** Envía los datos del formulario para registrar una solicitud pendiente de confirmación por correo electrónico.
- **Volver a la búsqueda.** Recupera la consulta con las fechas seleccionadas mediante un enlace de estilo secundario.

### 3.4. Solicitud pendiente de confirmación

Cuando la solicitud se guarda correctamente y se completa el envío del correo, el huésped vuelve a la página de disponibilidad y recibe el siguiente mensaje:

> Hemos recibido tu solicitud de reserva. Dispones de 10 minutos para confirmarla mediante el enlace enviado a tu correo electrónico.

El mensaje se presenta mediante un aviso verde de Bootstrap. El texto informa al huésped de la acción que todavía debe realizar y del plazo disponible.

Si se produce una incidencia durante el envío del correo, la aplicación utiliza un aviso de advertencia con las instrucciones correspondientes.

## 4. Confirmación mediante correo electrónico

El proceso de confirmación incorpora un correo electrónico, una página de revisión de la solicitud y una página destinada a los enlaces caducados o no válidos.

### 4.1. Presentación del correo electrónico

**Plantilla:** `aplicacion/resources/views/emails/confirmacion-reserva.blade.php`

El huésped recibe un correo que identifica al establecimiento y a la solicitud realizada.

El asunto contiene el número de referencia de la reserva. Por ejemplo:

> Confirma tu reserva n.º 17 · Hotel Restaurante Las Vegas

El contenido del correo incluye:

- Nombre del establecimiento.
- Número de referencia de la solicitud.
- Plazo de diez minutos desde la creación de la reserva.
- Instrucciones para revisar y confirmar la estancia.
- Enlace «Revisar mi reserva».
- Información sobre cómo proceder si vence el plazo.

La plantilla utiliza HTML sencillo. El entorno de desarrollo permite visualizar el resultado mediante la bandeja local de Mailpit.

### 4.2. Revisión de la solicitud

**Ruta:** `/reservas/{reservaId}/confirmar`  
**Vista:** `aplicacion/resources/views/reservas/confirmacion.blade.php`

Al abrir el enlace recibido por correo electrónico, el huésped accede a una página con el título «Solicitud de reserva n.º …».

La información se organiza mediante una lista de descripción HTML (`dl`, `dt` y `dd`) que relaciona cada dato con su valor.

La pantalla presenta:

- Número de referencia de la reserva.
- Número de habitación.
- Fecha de entrada.
- Fecha de salida.
- Precio total.
- Botón «Confirmar reserva», cuando la solicitud sigue pendiente y vigente.

El huésped puede revisar los datos antes de completar la confirmación. La apertura del enlace mantiene el estado pendiente de la solicitud.

### 4.3. Confirmación completada

Cuando el huésped pulsa «Confirmar reserva» dentro del plazo establecido, la aplicación procesa la solicitud y devuelve al usuario a la página de disponibilidad.

Si la operación se completa correctamente, aparece un mensaje verde con el número de referencia.

> Reserva confirmada. Número de reserva: 17.

Si se intenta repetir la confirmación cuando la reserva ya ha cambiado de estado, la aplicación muestra un aviso informativo.

### 4.4. Enlace caducado o no válido

**Vista:** `aplicacion/resources/views/reservas/enlace-no-valido.blade.php`

Cuando el huésped intenta utilizar un enlace caducado o cuya firma es incorrecta, la aplicación presenta una página específica con el siguiente contenido:

> Este enlace ha caducado o no es válido.
>
> Puedes volver a consultar la disponibilidad para las fechas de tu estancia.

El botón «Consultar disponibilidad» permite regresar al formulario de búsqueda.

La respuesta conserva el código HTTP `403` y presenta una explicación comprensible para el huésped. El mensaje se refiere a la validez del enlace, puesto que la reserva asociada podría haberse confirmado anteriormente.

El recorrido completo se describe en [Reserva de una habitación desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 5. Acceso de recepción

**Ruta:** `/login`  
**Vista:** `aplicacion/resources/views/auth/login.blade.php`

La cabecera identifica la aplicación como HostalManager.

Debajo, una tarjeta con el título «Acceso de recepción» reúne los siguientes elementos:

- Campo de correo electrónico.
- Campo de contraseña.
- Botón «Iniciar sesión».

En móvil, la tarjeta aprovecha el ancho disponible. En pantallas mayores, se mantiene centrada y reduce progresivamente su anchura. Los campos permanecen en una columna.

Cuando falla la autenticación, el formulario muestra el mensaje de error en un aviso rojo sin viñetas. Conserva el correo introducido y deja vacío el campo de contraseña.

Tras identificarse correctamente, el personal accede al panel de reservas de su establecimiento.

## 6. Panel de reservas de recepción

**Ruta:** `/panel/reservas`  
**Vista:** `aplicacion/resources/views/panel/reservas/index.blade.php`

Recepción consulta las reservas de su establecimiento mediante tarjetas.

En móvil se muestra una tarjeta por fila. A partir de 992 px, las tarjetas se distribuyen en dos columnas.

### 6.1. Información de cada tarjeta

La parte superior identifica la reserva mediante su número de referencia y muestra una etiqueta con el estado correspondiente.

El nombre del huésped se destaca mediante un encabezado. Debajo aparecen el número de habitación, las fechas de entrada y salida, el precio total y los datos de contacto.

El teléfono y el correo electrónico utilizan enlaces `tel:` y `mailto:`, lo que facilita iniciar una llamada o redactar un mensaje desde un dispositivo compatible.

Cuando el establecimiento carece de reservas, el panel muestra el mensaje «Todavía no hay reservas en este establecimiento.».

### 6.2. Representación visual de los estados

Los estados se muestran mediante etiquetas de Bootstrap (`badge`) con texto en castellano y colores diferenciados.

| Estado mostrado | Color | Clase de Bootstrap | Permite cancelar |
|---|---|---|---|
| Pendiente | Amarillo | `text-bg-warning` | Sí |
| Confirmada | Verde | `text-bg-success` | Sí |
| Cancelada | Rojo | `text-bg-danger` | No |
| Caducada | Gris | `text-bg-secondary` | No |

El estado «Caducada» se obtiene al comparar la fecha límite de una solicitud pendiente con la hora actual en el momento de cargar la vista.

Cuando vence el plazo de confirmación, la tarjeta muestra la etiqueta «Caducada» al actualizar el listado y deja de ofrecer la acción de cancelación.

### 6.3. Acciones disponibles

Las reservas confirmadas y las solicitudes pendientes vigentes incluyen un botón «Cancelar reserva» con borde rojo que ocupa todo el ancho del pie de la tarjeta.

El botón incorpora el número de referencia mediante la clase `visually-hidden` para facilitar su identificación mediante lectores de pantalla.

Tras una cancelación correcta, el panel muestra un mensaje de confirmación y mantiene visible la tarjeta con la etiqueta «Cancelada».

El enlace «Ver habitaciones» permite acceder a la gestión de habitaciones del establecimiento. La cabecera incluye el botón «Cerrar sesión».

## 7. Panel de habitaciones de recepción

**Ruta:** `/panel/habitaciones`  
**Vista:** `aplicacion/resources/views/panel/habitaciones/index.blade.php`

Cada tarjeta muestra el número de habitación, el tipo, el estado operativo y la acción disponible.

En móvil se presenta una tarjeta por fila. A partir de 992 px, las tarjetas se distribuyen en dos columnas.

### 7.1. Estados y acciones

| Estado operativo | Color de la etiqueta | Acción disponible |
|---|---|---|
| Activa | Verde | Poner en mantenimiento |
| En mantenimiento | Ámbar | Volver a activar |

Una habitación activa puede ofrecerse para las fechas en las que tenga disponibilidad y tarifa completa. Una habitación en mantenimiento queda excluida de las nuevas búsquedas.

Tras un cambio correcto, recepción recibe un mensaje de confirmación y la tarjeta refleja el nuevo estado operativo.

### 7.2. Avisos de reservas afectadas

Cuando recepción pone una habitación en mantenimiento y existen reservas confirmadas o solicitudes pendientes vigentes con estancias en curso o futuras, aparece un aviso adicional.

Por ejemplo:

> La habitación 201 tiene reservas en curso o futuras. Revísalas en el panel de reservas.

El cambio de estado operativo se mantiene y recepción puede consultar las reservas afectadas mediante el enlace «Ver reservas».

Las solicitudes caducadas, las reservas canceladas y las estancias cuya salida ya ha llegado quedan fuera de este aviso.

Si el establecimiento carece de habitaciones, el panel muestra un mensaje informativo.

Las operaciones disponibles para el personal se describen en [Panel de recepción](07_PANEL_DE_RECEPCION.md).

## 8. Criterios de presentación de mensajes

Las distintas pantallas utilizan los componentes de alerta de Bootstrap para proporcionar información sobre el resultado de las operaciones.

| Tipo de mensaje | Clase de Bootstrap | Uso |
|---|---|---|
| Operación correcta | `alert-success` | Solicitud registrada, reserva confirmada, cancelación realizada o cambio de estado completado. |
| Advertencia | `alert-warning` | Habitación ocupada, tarifa incompleta, incidencias de correo o reservas afectadas por mantenimiento. |
| Error | `alert-danger` | Errores de validación o autenticación. |
| Información neutra | `alert-secondary` | Búsqueda sin habitaciones disponibles y sugerencias de reintento. |

Los mensajes incluyen una explicación textual del resultado y, cuando corresponde, una indicación de la siguiente acción disponible.

## 9. Comprobaciones de la interfaz

Las comprobaciones de la interfaz combinan la revisión manual desde el navegador con pruebas automáticas de las respuestas generadas por Laravel.

| Área | Comprobación |
|---|---|
| Diseño adaptable | Distribución de formularios y tarjetas en diferentes anchuras de pantalla. |
| Navegación mediante teclado | Acceso a los campos, enlaces y botones mediante el teclado y revisión de los indicadores de foco. |
| Validación de formularios | Presentación de errores en español y conservación de los datos introducidos. |
| Disponibilidad | Presentación de habitaciones disponibles, ausencia de resultados y hora de reintento. |
| Solicitud de reserva | Presentación del resumen, datos del huésped y mensajes posteriores al envío. |
| Correo electrónico | Visualización del mensaje en Mailpit y acceso al enlace de revisión. |
| Confirmación | Visualización del resumen y disponibilidad del botón mientras la solicitud permanece vigente. |
| Enlace caducado | Presentación de la página informativa con respuesta HTTP `403`. |
| Panel de reservas | Representación de las reservas pendientes, confirmadas, canceladas y caducadas. |
| Panel de habitaciones | Presentación del estado operativo y de los avisos de mantenimiento. |

Las pruebas automáticas comprueban las vistas devueltas por Laravel, los mensajes y determinadas acciones disponibles. La distribución visual, la interacción táctil y la navegación mediante teclado requieren también una revisión desde el navegador.