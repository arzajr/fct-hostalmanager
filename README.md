# 🏨 HostalManager

**Sistema de gestión de reservas y disponibilidad para pequeños alojamientos turísticos**

Proyecto de FCT (Formación en Centros de Trabajo) del Ciclo Formativo de Grado Superior en Desarrollo de Aplicaciones Web (DAW).

---

## 📌 Descripción del proyecto

**HostalManager** es una aplicación web diseñada para centralizar la gestión de reservas del **Hotel Restaurante Las Vegas**, situado en Ribas de Sil, Lugo.

El proyecto se plantea como un Producto Mínimo Viable (MVP), con una planificación inicial de 40 horas de desarrollo efectivo, centrado en la consulta de disponibilidad, la reserva directa de habitaciones y la gestión de las estancias desde recepción.

La aplicación permite que los huéspedes soliciten una habitación directamente desde la web del establecimiento, sin necesidad de crear una cuenta ni utilizar plataformas externas de intermediación.

El sistema dispone de dos áreas principales:

- **Área pública.** Consulta de disponibilidad, cálculo del precio de la estancia, solicitud de reserva y confirmación mediante correo electrónico.
- **Área privada.** Panel de recepción protegido mediante autenticación para consultar y cancelar reservas y gestionar el estado operativo de las habitaciones.

---

## ⚙️ Funcionalidades principales

### Huéspedes

- Consulta de habitaciones disponibles por fechas.
- Validación de las fechas de entrada y salida.
- Cálculo del precio total según las tarifas vigentes para cada noche.
- Solicitud de reserva sin registro obligatorio.
- Confirmación mediante un enlace temporal firmado enviado por correo electrónico.
- Plazo de diez minutos para confirmar la solicitud.
- Liberación automática de la habitación al caducar una solicitud pendiente.
- Información sobre cuándo volver a consultar la disponibilidad.

### Personal de recepción

- Inicio y cierre de sesión.
- Consulta de las reservas del establecimiento.
- Consulta de los datos de contacto de los huéspedes.
- Identificación de reservas pendientes, confirmadas, canceladas y solicitudes caducadas.
- Cancelación de reservas confirmadas o pendientes vigentes.
- Consulta de habitaciones y tipos de alojamiento.
- Cambio del estado operativo de las habitaciones.
- Avisos de reservas afectadas al poner una habitación en mantenimiento.

---

## 🔄 Funcionamiento de una reserva

1. El huésped selecciona las fechas de entrada y salida.
2. La aplicación comprueba la disponibilidad y la cobertura de tarifas.
3. El huésped selecciona una habitación y consulta el precio total.
4. Completa el formulario con sus datos de contacto.
5. HostalManager registra una solicitud pendiente y bloquea la habitación durante diez minutos.
6. El huésped recibe un correo con un enlace temporal firmado.
7. Desde el enlace, revisa los datos de la estancia y confirma la reserva.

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
| Frontend | HTML5, CSS3, Blade y Bootstrap 5.3 |
| Recursos frontend | Vite |
| Entorno de desarrollo | Docker Desktop, Laravel Sail y WSL 2 con Ubuntu 24.04 LTS |
| Correo electrónico local | Mailpit y SMTP |
| Protección de formularios | Cloudflare Turnstile, CSRF y limitación de solicitudes |
| Pruebas automatizadas | PHPUnit y herramientas de testing de Laravel |
| Control de versiones | Git y GitHub |

La interfaz sigue un enfoque de diseño *Mobile First*, con componentes adaptables a dispositivos móviles y pantallas de escritorio.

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
- Claves foráneas, restricciones de unicidad y comprobación de fechas en MariaDB.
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

### Resultado de la verificación del 12 de diciembre de 2026

| Indicador | Resultado |
|---|---:|
| Pruebas superadas | 24 |
| Aserciones | 105 |
| Pruebas fallidas | 0 |

---

## 📁 Documentación del proyecto

La documentación técnica está organizada en el directorio [`docs/`](./docs).

| Documento | Contenido |
|---|---|
| [01 · Instalación y entorno](./docs/01_INSTALACION_Y_ENTORNO.md) | Configuración de Docker, Laravel Sail, MariaDB, Mailpit y Cloudflare Turnstile. |
| [02 · Base de datos](./docs/02_BASE_DE_DATOS.md) | Modelo de datos, relaciones, restricciones de integridad, estados y caducidad de reservas. |
| [03 · Seeders](./docs/03_SEEDERS.md) | Preparación de establecimientos, tipos de habitación, habitaciones, tarifas y cuentas de prueba. |
| [04 · Lógica de reservas](./docs/04_LOGICA_DE_RESERVAS.md) | Cálculo del precio, detección de solapamientos, disponibilidad y ciclo de vida de una reserva. |
| [05 · Consulta de disponibilidad](./docs/05_CONSULTA_DE_DISPONIBILIDAD.md) | Búsqueda de habitaciones, validación de fechas y avisos de posibles liberaciones. |
| [06 · Reserva desde el navegador](./docs/06_RESERVA_DESDE_NAVEGADOR.md) | Solicitud de reserva, protección del formulario, correo electrónico y confirmación de la estancia. |
| [07 · Panel de recepción](./docs/07_PANEL_DE_RECEPCION.md) | Autenticación, consulta y cancelación de reservas, mantenimiento de habitaciones y aislamiento por establecimiento. |
| [08 · Interfaz y maquetación](./docs/08_INTERFAZ_MAQUETACION.md) | Diseño adaptable, componentes de Bootstrap, accesibilidad y presentación de las vistas. |
| [Diario de desarrollo](./docs/diario-desarrollo.md) | Registro cronológico del desarrollo, decisiones técnicas, incidencias y comprobaciones realizadas. |

---

## 👤 Autor

**Manuel Arza Millán**

Desarrollo de Aplicaciones Web (DAW)

[GitHub](https://github.com/arzajr) · [LinkedIn](https://www.linkedin.com/in/manuelarza/)