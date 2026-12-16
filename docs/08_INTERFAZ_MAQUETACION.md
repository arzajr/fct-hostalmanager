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
| Bootstrap 5.3 | Rejilla adaptable, componentes de formulario, tarjetas, avisos y carruseles de fotografías. |
| JavaScript | Apertura y cierre del visor, navegación por la galería y actualización del contador de fotografías. |
| CSS3 | Personalización de los componentes y aplicación de los estilos propios del proyecto. |
| Vite | Procesamiento y carga de los recursos de la interfaz. |

La hoja de estilos compartida `aplicacion/resources/css/hostalmanager.css` importa Bootstrap y define los estilos propios de HostalManager. La vista de disponibilidad carga también `aplicacion/resources/js/app.js` mediante Vite.

```blade
@vite([
    'resources/css/hostalmanager.css',
    'resources/js/app.js'
])
```

El módulo `app.js` importa `Carousel` desde `bootstrap/js/dist/carousel`. Inicializa las galerías de las tarjetas por separado y prepara el visor compartido cuando la página contiene el elemento `#visor-fotografias`.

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

Los campos de fecha, el campo de huéspedes de la búsqueda, los botones principales y los enlaces con `.btn-volver` tienen una altura mínima de 44 píxeles para facilitar la interacción desde dispositivos táctiles.

La identidad visual se extiende también al correo electrónico de confirmación, que utiliza el azul corporativo `#1E3A5F`, el fondo gris claro `#F8F9FA` y tarjetas blancas con bordes redondeados.

El correo y las pantallas de revisión de la reserva mantienen una jerarquía visual común:

- Identificación del establecimiento.
- Título de la acción principal.
- Resumen de la estancia.
- Información sobre el plazo de confirmación.
- Botón principal de ancho completo.

Esta continuidad visual facilita que el huésped reconozca las distintas etapas de una misma operación, incluso cuando pasa del navegador al cliente de correo electrónico.

### 1.3. Diseño adaptable

La distribución se adapta al espacio disponible mediante el sistema de rejilla de Bootstrap.

| Elemento | Pantallas pequeñas | Desde 768 px | Desde 992 px |
|---|---|---|---|
| Fechas y ocupación de la búsqueda | Una columna | Tres columnas | Tres columnas |
| Tarjeta de disponibilidad | Galería, información y precio en vertical | Se mantiene la disposición vertical | Una tarjeta por fila con tres zonas de 4, 5 y 3 columnas |
| Datos del titular | Una columna | Dos columnas | Dos columnas |
| Formulario de solicitud de reserva | Ancho disponible | Ancho disponible | Ocho columnas de doce, centrado |
| Revisión de la reserva | Ancho disponible | Ocho columnas de doce | Seis columnas de doce |
| Pantalla de enlace no válido | Ancho disponible | Ocho columnas de doce | Seis columnas de doce |
| Formulario de acceso | Una columna | Una columna centrada | Anchura reducida y centrada |
| Reservas de recepción | Una por fila | Una por fila | Dos por fila |
| Habitaciones de recepción | Una por fila | Una por fila | Dos por fila |

Esta distribución permite consultar la información desde una pantalla estrecha sin depender de tablas con desplazamiento horizontal.

Las pantallas de confirmación y enlace no válido utilizan las clases `col-12`, `col-md-8` y `col-lg-6` de Bootstrap, combinadas con `justify-content-center`.

La reducción progresiva de la anchura permite aprovechar el espacio disponible en dispositivos móviles y limitar la longitud de las líneas de texto en pantallas de escritorio.

Los botones principales mantienen el ancho completo de su contenedor para facilitar su identificación y utilización desde dispositivos táctiles.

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
- Presentación de las fechas en formato `dd/mm/aaaa`.
- Identificación de la ocupación solicitada y de la capacidad máxima de las habitaciones.
- Asociación semántica entre etiquetas y valores mediante listas de descripción (`dl`, `dt` y `dd`).
- Uso de `aria-labelledby` para identificar las secciones de resumen de la estancia.
- Exclusión de iconos decorativos del árbol de accesibilidad mediante `aria-hidden="true"`.
- Presentación del plazo de confirmación en el horario local del establecimiento.
- Uso de tablas de maquetación con `role="presentation"` en el correo electrónico y encabezados de fila para identificar los datos de la estancia.

Las fotografías del catálogo incluyen textos alternativos. La galería identifica la habitación mediante `aria-label` y los botones de ampliación anuncian la fotografía que abren. El contador del visor utiliza `aria-live="polite"` para comunicar el cambio de posición. Las transiciones de desplazamiento y las animaciones del visor respetan la preferencia de movimiento reducido del dispositivo.

Por ejemplo, los enlaces «Reservar» incluyen el número de habitación mediante texto visualmente oculto. Esto permite distinguir el destino de cada enlace cuando se utiliza un lector de pantalla.

La conformidad completa con las pautas WCAG AA requiere una evaluación específica del conjunto de la aplicación.

## 2. Consulta de disponibilidad

**Ruta:** `/disponibilidad`  
**Vista:** `aplicacion/resources/views/disponibilidad.blade.php`

### 2.1. Relación con la maqueta inicial

La vista reúne las pantallas «Busca tu habitación» y «Habitaciones disponibles» de la maqueta inicial.

El huésped selecciona las fechas de entrada y salida e indica el número de personas que ocuparán la habitación. Los resultados se presentan debajo del mismo formulario, permitiendo modificar los criterios sin abandonar la página.

La cabecera identifica al Hotel Restaurante Las Vegas. El título «Busca tu habitación» presenta la acción principal.

### 2.2. Formulario de búsqueda

El formulario contiene los siguientes elementos:

| Elemento | Componente utilizado |
|---|---|
| Entrada | Campo HTML de tipo `date`. |
| Salida | Campo HTML de tipo `date`. |
| Huéspedes | Campo HTML de tipo `number`, con un mínimo de uno e incrementos enteros. |
| Buscar habitaciones | Botón principal de ancho completo. |

Los campos de fecha permiten utilizar los selectores disponibles en el navegador o dispositivo.

El campo de huéspedes utiliza los atributos `min="1"`, `step="1"` y `required`. Su valor inicial es uno.

En dispositivos móviles, los tres campos aparecen en una única columna. A partir de 768 px, se distribuyen en una fila mediante la clase `col-md-4`, ocupando cada uno un tercio del espacio disponible.

El botón de búsqueda permanece debajo de los campos y ocupa el ancho completo del formulario.

Después de realizar una consulta, la interfaz conserva las fechas y el número de huéspedes seleccionados.

### 2.3. Presentación de resultados

La sección «Habitaciones disponibles» resume las fechas, la ocupación solicitada y el número de noches. Los textos se adaptan al singular y al plural.

> Del 10/01/2027 al 12/01/2027 · 2 huéspedes · 2 noches

La vista conserva el orden recibido del controlador. Para dos huéspedes, las habitaciones dobles disponibles aparecen antes que las triples. Dentro de cada grupo se ordenan por número de habitación.

#### Distribución de las tarjetas

Cada habitación ocupa una tarjeta de la lista de resultados. La clase `.tarjeta-habitacion` aplica un fondo blanco, un borde gris claro, esquinas redondeadas de 12 px y una sombra suave. El título identifica el número y el tipo de habitación. La capacidad máxima se muestra debajo para distinguirla de la ocupación solicitada.

En móvil, la fotografía encabeza la tarjeta. Debajo se presentan la información de la habitación, los servicios y el importe de la estancia. A partir de 992 px, la rejilla de Bootstrap distribuye las tres zonas en una sola fila.

| Zona | Clases de Bootstrap | Contenido en escritorio |
|---|---|---|
| Galería | `col-12 col-lg-4` | La fotografía ocupa la altura de la tarjeta y dispone de controles superpuestos. |
| Información | `col-12 col-lg-5` | Número, tipo, capacidad, descripciones y servicios. |
| Precio y reserva | `col-12 col-lg-3` | Importe total, noches, huéspedes y enlace «Reservar». |

#### Descripciones y servicios

La descripción general explica las características del tipo de habitación. La descripción individual recoge particularidades de la habitación física. Por ejemplo, la habitación 201 comparte con las demás dobles la descripción de las camas separadas y añade información sobre su balcón y su escritorio. Cada párrafo se incluye solo cuando hay texto disponible.

Los servicios se presentan como una lista de etiquetas que pasan a la línea siguiente cuando se agota el ancho disponible. El balcón, las vistas a la montaña, el aire acondicionado, el escritorio y el secador de pelo aparecen primero cuando la habitación dispone de ellos. El resto de los servicios se muestra a continuación. Si la colección está vacía, se omite la sección completa.

| Estilo | Fondo | Borde | Peso del texto |
|---|---|---|---:|
| `.etiqueta-servicio` | `#EDF2F7` | `#DCE5EF` | 500 |
| `.servicio-destacado` | `#DCE8F5` | `#A9C3DF` | 600 |

#### Precio y acceso a la reserva

El bloque `.resumen-precio` utiliza un fondo `#F8FAFC` y un separador superior en móvil. En escritorio, el separador pasa al lateral izquierdo y el contenido se centra. El importe se destaca en azul corporativo y se presenta con dos decimales. Debajo se indican las noches y la ocupación a las que corresponde.

Para la habitación 201, una búsqueda del 10 al 12 de enero de 2027 para dos huéspedes muestra **120,00 €** por la estancia completa. El enlace «Reservar» conserva la habitación seleccionada, las fechas y el número de huéspedes. Su texto accesible incluye el número de habitación.

### 2.4. Mensajes de disponibilidad

La interfaz adapta el mensaje al resultado de la búsqueda.

| Situación | Información mostrada |
|---|---|
| Primera visita | Formulario de búsqueda sin resultados previos. |
| Fechas incorrectas | Aviso con las indicaciones necesarias para corregirlas. |
| Ocupación incorrecta | Mensaje de validación relacionado con el número de huéspedes. |
| Habitaciones disponibles | Tarjetas con fotografías, información, servicios, precio total y acceso a la reserva. |
| Sin habitaciones compatibles disponibles | Mensaje de ausencia de resultados y sugerencia de probar con otras fechas. |
| Sin disponibilidad y con solicitudes pendientes que podrían liberar una habitación compatible | Mensaje que indica cuándo volver a consultar. |

Cuando una habitación compatible podría quedar libre al vencer el plazo de confirmación, el huésped recibe un aviso similar al siguiente:

> No hay habitaciones disponibles para las fechas y el número de huéspedes seleccionados. Hay solicitudes pendientes de confirmación. Puedes volver a consultar la disponibilidad a partir de las 18:10:35.

La hora se presenta en el horario local del establecimiento (`Europe/Madrid`), incluyendo horas, minutos y segundos.

El funcionamiento de la búsqueda se detalla en [Consulta de disponibilidad de habitaciones](05_CONSULTA_DE_DISPONIBILIDAD.md).

### 2.5. Galería de fotografías

Cada tarjeta dispone de un carrusel independiente con un identificador formado por `galeria-` y el identificador de la habitación. Los atributos `data-bs-target` de los botones y los indicadores apuntan a esa galería. Al cambiar la fotografía de una habitación se conserva la posición de las demás.

La vista utiliza el orden de las imágenes recibido del controlador. La primera fotografía recibe la clase `active` mediante `$loop->first`. Los indicadores utilizan `$loop->index` para seleccionar la imagen desde cero y `$loop->iteration` para anunciar al usuario la posición desde uno.

| Fotografías disponibles | Presentación |
|---|---|
| Ninguna | Se reserva un espacio con el texto «Fotografía no disponible». El enlace de reserva sigue disponible. |
| Una | Se muestra una fotografía ampliable sin controles de desplazamiento. |
| Dos o más | Se muestran las flechas, los indicadores de posición y la navegación táctil. |

En las tarjetas, las imágenes de demostración tienen unas dimensiones de 750 × 500 px. Los atributos de tamaño y la proporción `3 / 2` permiten reservar espacio durante la carga. El atributo `loading="lazy"` permite al navegador aplazar la descarga de imágenes alejadas de la zona visible.

En escritorio, la galería ocupa la altura disponible en su columna. La regla `object-fit: cover` conserva las proporciones de la imagen y recorta los bordes cuando es necesario. Las flechas y los indicadores se apoyan sobre fondos oscuros semitransparentes para mantener su visibilidad sobre fotografías claras.

Las fotografías se generaron mediante inteligencia artificial para el catálogo de demostración. La organización de los recursos y los textos alternativos se describe en [Datos de prueba](03_SEEDERS.md).

### 2.6. Visor ampliado

La página comparte un único elemento `<dialog>` entre las habitaciones. Cada fotografía se encuentra dentro de un botón que puede activarse con el ratón, mediante pulsación táctil o desde el teclado.

1. Al abrir el visor, JavaScript identifica la galería de origen y la posición de la fotografía seleccionada.
2. El contenido anterior se sustituye por las imágenes de esa habitación. Cada imagen conserva su ruta y su texto alternativo.
3. El encabezado identifica la habitación y el contador indica la posición. Al abrir la segunda imagen de una galería de tres, el contador muestra «2 de 3».
4. El método `showModal()` abre el diálogo. El botón de cierre recibe el foco inicial y se bloquea el desplazamiento de la página de fondo mientras el visor permanece abierto.

El visor utiliza `object-fit: contain` para mostrar el encuadre completo. Su anchura se limita al 94 % del ancho de la ventana y a un máximo de 900 px. La altura de la fotografía se limita al 70 % de la altura dinámica de la ventana.

| Acción | Comportamiento |
|---|---|
| Pulsar una flecha, deslizar sobre la imagen o utilizar las teclas izquierda y derecha | Se muestra la fotografía anterior o siguiente de la misma habitación. La navegación es circular. |
| Finalizar el desplazamiento | El evento `slid.bs.carousel` actualiza el contador de fotografías. |
| Pulsar el botón de cierre, la tecla Escape o el fondo exterior | Se ejecuta la misma función de cierre del visor. |
| Abrir una fotografía de otra habitación | Se sustituyen las imágenes y se actualizan el encabezado y el contador. |

### 2.7. Movimiento y transiciones

Los carruseles mantienen desactivada la reproducción automática. El huésped decide cuándo cambiar de fotografía. La configuración de movimiento del dispositivo determina cómo se presentan los cambios.

| Interacción | Movimiento permitido | Movimiento reducido |
|---|---|---|
| Cambiar de fotografía en la tarjeta o en el visor | Desplazamiento horizontal de 700 ms. | Cambio directo de imagen. |
| Abrir el visor | Aparición progresiva y ampliación desde el 88 % hasta el tamaño final en 350 ms. El fondo se oscurece durante la apertura. | Apertura inmediata. |
| Cerrar el visor | Reducción hasta el 90 % y desaparición progresiva en 250 ms. | Cierre inmediato. |

La hoja de estilos activa el desplazamiento y la apertura mediante `@media (prefers-reduced-motion: no-preference)`. Para el cierre, JavaScript consulta `matchMedia('(prefers-reduced-motion: reduce)')`. Cuando se permite el movimiento, espera a que termine la animación antes de llamar a `close()`. El fondo oscuro desaparece al cerrarse el diálogo.

## 3. Formulario de solicitud de reserva

**Ruta:** `/habitaciones/{habitacionId}/reservar`  
**Vista:** `aplicacion/resources/views/reservas/create.blade.php`

El huésped accede desde el enlace «Reservar» de una habitación disponible. La pantalla «Tus datos» mantiene la cabecera del establecimiento y reúne el formulario y el resumen de la estancia en una sola página.

### 3.1. Datos del titular

El formulario solicita los datos de contacto de un único titular, independientemente del número de personas incluidas en la reserva. Esta decisión simplifica el proceso de solicitud y evita introducir campos adicionales para los acompañantes en la versión actual.

| Campo | Información solicitada |
|---|---|
| Nombre | Nombre del huésped. |
| Apellidos | Apellidos del huésped. |
| Correo electrónico | Dirección a la que se enviará el enlace de confirmación. |
| Teléfono | Número de contacto para la gestión de la estancia. |

En móvil, los cuatro campos se presentan en una columna. A partir de 768 px, se distribuyen en dos columnas, con el nombre y los apellidos en la primera fila y los datos de contacto en la segunda.

Cada campo dispone de una etiqueta visible. Si Laravel detecta un error, la vista recupera los valores introducidos y presenta el mensaje junto al campo correspondiente.

Cuando el error afecta a las fechas o al número de huéspedes, la interfaz presenta un aviso al inicio del formulario con el enlace «Corregir los datos en la búsqueda». Desde esta acción se pueden modificar los criterios de la estancia y consultar nuevamente la disponibilidad.

### 3.2. Resumen de la estancia

Una tarjeta blanca situada debajo de los datos del huésped muestra la información de la estancia seleccionada.

| Dato | Formato de presentación |
|---|---|
| Habitación | Número de habitación. |
| Entrada | `dd/mm/aaaa` |
| Salida | `dd/mm/aaaa` |
| Huéspedes | Número total de personas que ocuparán la habitación. |
| Precio total | Importe en euros con dos decimales. |

Las etiquetas se alinean a la izquierda y los valores a la derecha. El importe total se destaca mediante un mayor grosor de la tipografía.

La ocupación se muestra dentro del resumen como información de consulta. Si el usuario desea modificarla, puede utilizar el enlace «Volver a la búsqueda», dado que un cambio en el número de huéspedes puede afectar a las habitaciones que cumplen los requisitos.

### 3.3. Verificación y acciones

Cuando Cloudflare Turnstile está activo, el componente de verificación aparece entre el resumen de la estancia y el botón de envío.

Los errores relacionados con la verificación se presentan dentro del formulario y permiten repetir el intento conservando los datos introducidos.

La pantalla dispone de dos acciones principales:

- **Confirmar reserva.** Envía los datos del formulario para registrar una solicitud pendiente de confirmación por correo electrónico.
- **Volver a la búsqueda.** Recupera la consulta con las fechas y el número de huéspedes seleccionados mediante un enlace de estilo secundario.

### 3.4. Solicitud pendiente de confirmación

Cuando la solicitud se guarda correctamente y se completa el envío del correo, el huésped vuelve a la página de disponibilidad y recibe el siguiente mensaje:

> Hemos recibido tu solicitud de reserva. Dispones de 10 minutos para confirmarla mediante el enlace enviado a tu correo electrónico.

El mensaje se presenta mediante un aviso verde de Bootstrap. El texto informa al huésped de la acción que todavía debe realizar y del plazo disponible.

Si se produce una incidencia durante el envío del correo, la aplicación utiliza un aviso de advertencia con las instrucciones correspondientes.

## 4. Confirmación mediante correo electrónico

El proceso de confirmación comprende un correo electrónico, una página de revisión de la solicitud y una pantalla destinada a los enlaces caducados o no válidos.

Las tres interfaces comparten elementos visuales con el resto del recorrido público de reserva.

### 4.1. Presentación del correo electrónico

**Plantilla:** `aplicacion/resources/views/emails/confirmacion-reserva.blade.php`

El titular recibe un correo que identifica al establecimiento y a la solicitud realizada.

El asunto contiene el número de referencia de la reserva. Por ejemplo:

> Confirma tu reserva n.º 20 · Hotel Restaurante Las Vegas

El mensaje se organiza mediante una tarjeta central blanca sobre un fondo gris claro, con una anchura máxima de 560 píxeles.

| Sección | Contenido |
|---|---|
| Cabecera | Nombre del establecimiento en azul corporativo. |
| Introducción | Título «Confirma tu reserva» y número de referencia. |
| Resumen de la estancia | Habitación, entrada, salida, huéspedes y precio total. |
| Instrucciones | Plazo de diez minutos y pasos para completar la confirmación. |
| Acción principal | Enlace «Confirmar mi reserva» presentado como botón de ancho completo. |
| Información adicional | Consecuencias de la caducidad e indicaciones para destinatarios que no hayan realizado la solicitud. |

El resumen utiliza un fondo gris claro, bordes redondeados y una separación visual entre los datos de la estancia y el importe total.

El precio se destaca mediante un tamaño de letra superior, un mayor grosor tipográfico y el color corporativo.

#### Compatibilidad con clientes de correo

La plantilla utiliza HTML con tablas de maquetación y estilos CSS en línea para favorecer su compatibilidad con diferentes clientes de correo electrónico.

Los estilos se incluyen directamente en el mensaje, sin depender de Bootstrap, Vite ni de la carga de hojas de estilo externas.

Las tablas destinadas exclusivamente a organizar la presentación incorporan `role="presentation"`. La tabla que contiene los datos de la estancia utiliza encabezados de fila mediante `th` y `scope="row"`.

La familia tipográfica establece Instrument Sans como primera opción, seguida de Arial y una fuente genérica sin remates cuando las anteriores no están disponibles.

La presentación del correo se ha comprobado en el entorno de desarrollo mediante Mailpit.

### 4.2. Revisión de la solicitud

**Ruta:** `/reservas/{reservaId}/confirmar`  
**Vista:** `aplicacion/resources/views/reservas/confirmacion.blade.php`

Al abrir el enlace recibido por correo electrónico, el huésped accede a una página de revisión que mantiene la cabecera del establecimiento y el fondo claro de la aplicación.

El contenido se organiza dentro de una tarjeta blanca centrada, con bordes redondeados, una sombra suave y una anchura adaptable al dispositivo.

#### Jerarquía visual

La tarjeta presenta la información en el siguiente orden:

1. Etiqueta identificativa del estado de la reserva.
2. Título e instrucciones de la acción disponible.
3. Resumen de la estancia.
4. Aviso sobre el plazo de confirmación cuando corresponde.
5. Botón de acción principal o enlace de navegación secundaria.

El resumen utiliza una sección diferenciada mediante un fondo gris claro y un borde. Las etiquetas se alinean a la izquierda y los valores a la derecha.

La información se organiza mediante una lista de descripción HTML (`dl`, `dt` y `dd`), que relaciona cada dato con su valor.

El precio total se presenta separado del resto de los datos mediante un borde superior y una tipografía destacada.

#### Representación visual de los estados

La plantilla contempla diferentes presentaciones en función del estado de la solicitud y de la posibilidad de confirmarla.

| Estado mostrado | Color | Clase de Bootstrap | Acción disponible |
|---|---|---|---|
| Pendiente de confirmación | Amarillo | `text-bg-warning` | Confirmar reserva |
| Confirmada | Verde | `text-bg-success` | Volver a la búsqueda |
| Cancelada | Gris | `text-bg-secondary` | Volver a la búsqueda |
| Caducada | Rojo | `text-bg-danger` | Volver a la búsqueda |

La presentación de estos estados requiere que la petición supere previamente la validación del enlace firmado. Cuando la firma ha vencido o es incorrecta, se muestra la pantalla específica de enlace no válido.

#### Información sobre el plazo de confirmación

Mientras la solicitud permanece pendiente y vigente, la interfaz muestra un aviso de advertencia con la hora límite de confirmación.

La fecha almacenada se convierte a la zona horaria `Europe/Madrid` y se presenta mediante el formato de horas, minutos y segundos.

El aviso incluye una explicación similar a la siguiente:

> Tu habitación está bloqueada temporalmente.
>
> Confirma tu reserva antes de las 22:29:06 (hora peninsular española).

Debajo del aviso se sitúa el botón «Confirmar reserva», con el color corporativo y una anchura del 100 % del contenedor.

Un texto secundario informa de que la habitación volverá a estar disponible si se supera el plazo sin confirmar.

### 4.3. Confirmación completada

Cuando el huésped pulsa «Confirmar reserva» dentro del plazo establecido, la aplicación procesa la solicitud y devuelve al usuario a la página de disponibilidad.

Si la operación se completa correctamente, aparece un mensaje verde con el número de referencia.

> Reserva confirmada. Número de reserva: 20.

Si se intenta repetir la confirmación cuando la reserva ya ha cambiado de estado, la aplicación muestra un aviso informativo.

Mientras el enlace firmado siga vigente, una nueva visita a la página de revisión permite identificar que la reserva ya está confirmada.

### 4.4. Enlace caducado o no válido

**Vista:** `aplicacion/resources/views/reservas/enlace-no-valido.blade.php`

Cuando el huésped utiliza un enlace caducado o cuya firma es incorrecta, la aplicación presenta una pantalla específica con el título «Este enlace ha caducado o no es válido».

La pantalla mantiene la misma estructura visual que la página de revisión de la solicitud:

- Cabecera del establecimiento.
- Fondo gris claro.
- Tarjeta blanca centrada con bordes redondeados.
- Icono de reloj mediante SVG.
- Etiqueta de estado «Enlace no válido».
- Explicación de las posibles causas.
- Botón «Consultar disponibilidad».
- Información adicional para huéspedes que ya hayan confirmado su reserva.

El icono se incluye directamente en el HTML mediante SVG, evitando incorporar dependencias adicionales. Al tratarse de un elemento decorativo, utiliza `aria-hidden="true"`.

Las posibles causas se agrupan en un bloque visualmente diferenciado para facilitar su lectura.

La pantalla conserva el código HTTP `403` y evita mostrar información privada de la reserva. El mensaje se refiere a la validez del enlace, puesto que la solicitud correspondiente podría haberse confirmado anteriormente.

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

El nombre del huésped se destaca mediante un encabezado. Debajo aparecen el número de habitación, la ocupación de la estancia, las fechas de entrada y salida, el precio total y los datos de contacto.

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
| Advertencia | `alert-warning` | Habitación ocupada, capacidad insuficiente al acceder a una reserva, tarifa incompleta, plazo de confirmación, incidencias de correo o reservas afectadas por mantenimiento. |
| Error | `alert-danger` | Errores de validación de fechas, ocupación, datos personales o autenticación. |
| Información neutra | `alert-secondary` | Búsqueda sin habitaciones disponibles y sugerencias de reintento. |

Los mensajes incluyen una explicación textual del resultado y, cuando corresponde, una indicación de la siguiente acción disponible.

## 9. Comprobaciones de la interfaz

Las comprobaciones de la interfaz combinan la revisión manual desde el navegador con pruebas automáticas de las respuestas generadas por Laravel.

| Área | Comprobación |
|---|---|
| Diseño adaptable | Distribución de formularios, tarjetas y resúmenes en diferentes anchuras de pantalla. |
| Navegación mediante teclado | Acceso a los campos, enlaces y botones mediante el teclado y revisión de los indicadores de foco. |
| Validación de formularios | Presentación de errores en español y conservación de los datos introducidos. |
| Selección de huéspedes | Introducción de valores enteros positivos y conservación de la ocupación seleccionada. |
| Disponibilidad | Presentación de habitaciones compatibles, capacidad máxima, ausencia de resultados y hora de reintento. |
| Tarjetas del catálogo | Orden de las zonas en móvil y escritorio, información de la habitación, servicios destacados e importe total según el número de noches. |
| Galerías independientes | Cambio de fotografía mediante flechas, indicadores y gestos táctiles sin modificar las demás tarjetas. |
| Visor ampliado | Apertura en la imagen seleccionada, contador, navegación circular y cierre mediante botón, Escape o pulsación exterior. |
| Movimiento reducido | Cambio inmediato de fotografías y apertura y cierre del visor sin animación cuando el dispositivo solicita reducir el movimiento. |
| Solicitud de reserva | Presentación de los datos del titular, resumen de la estancia, ocupación y precio total. |
| Correo electrónico | Visualización en Mailpit del diseño corporativo, resumen de la estancia y enlace de confirmación. |
| Revisión de la solicitud | Presentación de la tarjeta, estado, ocupación, precio y hora límite de confirmación. |
| Confirmación | Disponibilidad del botón mientras la solicitud permanece vigente y presentación del resultado de la operación. |
| Enlace caducado | Presentación de la pantalla informativa personalizada con respuesta HTTP `403`. |
| Panel de reservas | Representación de las reservas pendientes, confirmadas, canceladas y caducadas. |
| Panel de habitaciones | Presentación del estado operativo y de los avisos de mantenimiento. |

Las pruebas automáticas comprueban las vistas devueltas por Laravel, los mensajes y determinadas acciones disponibles. La distribución visual, la interacción táctil y la navegación mediante teclado requieren también una revisión desde el navegador.
