# 🏨 HostalManager

**Sistema de gestión de reservas y disponibilidad para pequeños alojamientos turísticos**

Proyecto de FCT (Formación en Centros de Trabajo) del Ciclo Formativo de Grado Superior en Desarrollo de Aplicaciones Web (DAW).

---

## 📌 Descripción del proyecto

**HostalManager** es una aplicación web diseñada para centralizar la gestión de reservas del **Hotel Restaurante Las Vegas**, situado en Ribas de Sil, Lugo.

El proyecto se plantea como un Producto Mínimo Viable (MVP), con una planificación inicial de 40 horas de desarrollo efectivo, centrado en la consulta de disponibilidad, la reserva directa de habitaciones y la gestión de las estancias desde recepción.

La aplicación permite que los huéspedes soliciten una habitación directamente desde la web del establecimiento, sin necesidad de crear una cuenta ni utilizar plataformas externas de intermediación.

El sistema dispone de dos áreas principales:

- **Área pública.** Consulta de disponibilidad por fechas y número de huéspedes, cálculo del precio de la estancia, solicitud de reserva y confirmación mediante correo electrónico.
- **Área privada.** Panel de recepción protegido mediante autenticación para consultar y cancelar reservas y gestionar el estado operativo de las habitaciones.

---

## ⚙️ Funcionalidades principales

### Huéspedes

- Búsqueda por fechas de entrada y salida y número de huéspedes.
- Selección de habitaciones con capacidad suficiente, dando prioridad a las que se ajustan al número de personas.
- Consulta de la capacidad máxima y posibilidad de volver a la búsqueda sin perder los criterios seleccionados.
- Cálculo del precio por habitación y noche, con un único titular por reserva.
- Resumen de la estancia en el formulario, el correo y la página de confirmación.
- Confirmación mediante un enlace firmado con un plazo de diez minutos desde la solicitud.
- Liberación automática al vencer el plazo y aviso de cuándo volver a buscar si puede quedar libre una habitación compatible.
- Catálogo visual de habitaciones con fotografías, descripciones y servicios diferenciados.
- Galerías interactivas con ampliación de fotografías, navegación táctil y mediante teclado.
- Presentación del número de noches y del precio total de la estancia antes de acceder al formulario de reserva.

### Personal de recepción

- Inicio y cierre de sesión.
- Consulta de las reservas del establecimiento.
- Consulta de los datos de contacto de los titulares.
- Identificación de reservas pendientes, confirmadas, canceladas y solicitudes caducadas.
- Cancelación de reservas confirmadas o pendientes vigentes.
- Consulta de habitaciones y tipos de alojamiento.
- Cambio del estado operativo de las habitaciones.
- Avisos de reservas afectadas al poner una habitación en mantenimiento.

---

## 🔄 Funcionamiento de una reserva

1. El huésped elige las fechas e indica cuántas personas se alojarán, incluido el titular.
2. La aplicación descarta las habitaciones con capacidad insuficiente, comprueba la disponibilidad y verifica que todas las noches tengan tarifa.
3. El huésped elige una habitación, revisa el precio total e introduce los datos de contacto del titular.
4. Al recibir el formulario, el servidor vuelve a comprobar la capacidad, la disponibilidad y el precio. Si la solicitud es válida, guarda la ocupación y bloquea la habitación completa durante diez minutos.
5. El titular recibe un correo con el resumen y abre **Confirmar mi reserva** para revisar los datos y la hora límite.
6. La reserva pasa a confirmada cuando el titular pulsa **Confirmar reserva** en la página de revisión dentro del plazo.

**Ejemplo.** Para dos noches a 60 € por noche, una habitación doble cuesta 120 € tanto para una persona como para dos. Si la reserva una sola persona, la habitación queda ocupada por completo. Para tres huéspedes, la búsqueda la descarta.

Si el plazo vence antes de que el huésped confirme, la solicitud deja de bloquear la habitación y queda identificada como caducada en el panel de recepción.

| Estado mostrado | Estado almacenado | ¿Bloquea la habitación? |
|---|---|---|
| Pendiente | `pending` con plazo vigente | Sí |
| Confirmada | `confirmed` | Sí |
| Cancelada | `cancelled` | No |
| Caducada | `pending` con plazo vencido | No |

La caducidad se calcula mediante la fecha límite almacenada en la reserva. El precio registrado al crear la solicitud se conserva aunque las tarifas cambien posteriormente.

---

## 🛠️ Tecnologías utilizadas

| Área | Tecnologías |
|---|---|
| Backend | PHP 8.5 y Laravel 13 |
| Arquitectura | MVC y servicios de lógica de negocio |
| Acceso a datos | Laravel Query Builder y Eloquent ORM |
| Base de datos | MariaDB 11.4 |
| Frontend | HTML5, CSS3, JavaScript, Blade y Bootstrap 5.3 |
| Recursos frontend | Vite |
| Entorno de desarrollo | Docker Desktop, Laravel Sail y WSL 2 con Ubuntu 24.04 LTS |
| Correo electrónico local | Mailpit y SMTP |
| Protección de formularios | Cloudflare Turnstile, CSRF y limitación de solicitudes |
| Pruebas automatizadas | PHPUnit y herramientas de testing de Laravel |
| Control de versiones | Git y GitHub |

La interfaz sigue un enfoque de diseño *Mobile First*, con componentes adaptables a dispositivos móviles y pantallas de escritorio. El correo mantiene los colores y el resumen de la web mediante estilos en línea. Los enlaces caducados o no válidos muestran una página con acceso a una nueva búsqueda, sin datos de la reserva.

---

## 🔐 Seguridad e integridad de los datos

HostalManager incorpora las siguientes medidas:

- Autenticación del personal de recepción.
- Aislamiento de las operaciones y consultas por establecimiento.
- Protección CSRF en los formularios.
- Validación de los datos recibidos en el servidor.
- Limitación de solicitudes de reserva a cinco intentos por minuto para visitantes sin autenticar.
- Verificación de formularios mediante Cloudflare Turnstile.
- Enlaces temporales firmados para la confirmación de reservas.
- Transacciones de base de datos para el registro de huéspedes y reservas.
- Bloqueo de filas mediante `lockForUpdate()` durante la creación de reservas.
- Detección de solapamientos entre estancias.
- Claves foráneas, restricciones de unicidad y restricciones de fechas y ocupación mínima en MariaDB.
- Validación de la capacidad máxima y de la pertenencia de la habitación y su tipo al mismo establecimiento al reservar.
- Base de datos independiente para las pruebas automatizadas.

---

## 🐳 Entorno de desarrollo

La aplicación utiliza tres servicios definidos en `aplicacion/compose.yaml`.

| Servicio | Función |
|---|---|
| `laravel.test` | Ejecución de la aplicación Laravel. |
| `mariadb` | Almacenamiento de los datos de desarrollo y pruebas. |
| `mailpit` | Recepción y consulta local de correos electrónicos. |

### Arranque del entorno

Con Docker Desktop en ejecución y las dependencias del proyecto instaladas, desde el directorio `aplicacion/`:

```bash
./vendor/bin/sail up -d
```

Para comprobar el estado de los servicios:

```bash
./vendor/bin/sail ps
```

### Accesos locales

| Funcionalidad | Dirección |
|---|---|
| Aplicación | [http://localhost](http://localhost) |
| Consulta de disponibilidad | [http://localhost/disponibilidad](http://localhost/disponibilidad) |
| Acceso de recepción | [http://localhost/login](http://localhost/login) |
| Bandeja de correo de Mailpit | [http://localhost:8025](http://localhost:8025) |

La configuración del entorno, las variables de correo electrónico y la preparación de una demostración local se describen en la [guía de instalación y entorno](./docs/01_INSTALACION_Y_ENTORNO.md).

---

## 🧪 Pruebas automatizadas

Las pruebas utilizan una base de datos independiente denominada `testing`, separada de la base de desarrollo `laravel`.

La batería de pruebas incluye comprobaciones sobre:

- Ocupación mínima y máxima, precio por habitación y conservación del número de huéspedes.
- Filtrado por capacidad, orden de los resultados y avisos de reintento para habitaciones compatibles.
- Disponibilidad y solapamiento de reservas.
- Caducidad de solicitudes pendientes.
- Confirmación mediante enlaces temporales firmados.
- Prevención de confirmaciones repetidas.
- Registro de reservas desde el navegador.
- Verificación mediante Cloudflare Turnstile.
- Limitación de solicitudes.
- Gestión de errores durante el envío de correos.
- Cancelación de reservas.
- Cambios de estado de las habitaciones.
- Aislamiento entre establecimientos.

Para ejecutar todas las pruebas desde `aplicacion/`:

```bash
./vendor/bin/sail artisan test
```

Para ejecutar las ocho pruebas específicas de capacidad y ocupación desde el mismo directorio:

```bash
./vendor/bin/sail artisan test --filter=CapacidadHabitacionTest
```

**Verificación del 14 de diciembre de 2026.** La batería completa finalizó con **32 pruebas superadas y 0 fallidas**.

---

## 📁 Documentación del proyecto

La documentación técnica está organizada en el directorio [`docs/`](./docs).

| Documento | Contenido |
|---|---|
| [01 · Instalación y entorno](./docs/01_INSTALACION_Y_ENTORNO.md) | Configuración de Docker, Laravel Sail, MariaDB, Mailpit y Cloudflare Turnstile. |
| [02 · Base de datos](./docs/02_BASE_DE_DATOS.md) | Modelo de datos, relaciones, restricciones de integridad, estados y caducidad de reservas. |
| [03 · Seeders](./docs/03_SEEDERS.md) | Preparación del establecimiento, habitaciones, tarifas, fotografías, servicios y cuentas de prueba. |
| [04 · Lógica de reservas](./docs/04_LOGICA_DE_RESERVAS.md) | Cálculo del precio, detección de solapamientos, disponibilidad y ciclo de vida de una reserva. |
| [05 · Consulta de disponibilidad](./docs/05_CONSULTA_DE_DISPONIBILIDAD.md) | Búsqueda por fechas y ocupación, catálogo visual, cálculo del precio total y avisos de posibles liberaciones. |
| [06 · Reserva desde el navegador](./docs/06_RESERVA_DESDE_NAVEGADOR.md) | Solicitud de reserva, protección del formulario, correo electrónico y confirmación de la estancia. |
| [07 · Panel de recepción](./docs/07_PANEL_DE_RECEPCION.md) | Autenticación, consulta y cancelación de reservas, mantenimiento de habitaciones y aislamiento por establecimiento. |
| [08 · Interfaz y maquetación](./docs/08_INTERFAZ_MAQUETACION.md) | Diseño adaptable, componentes de Bootstrap, galerías interactivas, animaciones y accesibilidad. |
| [09 · Futuras mejoras](./docs/09_FUTURAS_MEJORAS.md) | Seguimiento de las mejoras de reservas, recepción, interfaz y seguridad, y ampliaciones previstas para versiones posteriores. |
| [Diario de desarrollo](./docs/diario-desarrollo.md) | Registro cronológico del desarrollo, decisiones técnicas, incidencias y comprobaciones realizadas. |

---

## 👤 Autor

**Manuel Arza Millán**

Desarrollo de Aplicaciones Web (DAW)

[GitHub](https://github.com/arzajr) · [LinkedIn](https://www.linkedin.com/in/manuelarza/)
