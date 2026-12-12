# Instalación y entorno de HostalManager

HostalManager se ejecuta en Ubuntu sobre WSL 2 con Docker Desktop. Laravel Sail gestiona los tres servicios definidos en `aplicacion/compose.yaml`.

| Servicio | Función | Acceso en el entorno local |
|---|---|---|
| `laravel.test` | Ejecuta Laravel 13 con PHP 8.5 y atiende las peticiones del navegador. | `http://localhost` |
| `mariadb` | Almacena los datos de la aplicación y de las pruebas automáticas en MariaDB 11.4. | Desde Laravel, `mariadb:3306` |
| `mailpit` | Recibe los correos de desarrollo mediante SMTP y permite consultarlos desde el navegador. | Desde Laravel, `mailpit:1025`. Bandeja local en `http://localhost:8025` |

Los apartados 1 a 3 documentan cómo se creó la aplicación. Para trabajar con el entorno ya preparado, la secuencia habitual comienza en el [apartado 4](#4-arranque-habitual-del-entorno).

## 1. Creación inicial de la aplicación

La aplicación se creó desde la raíz del repositorio mediante un contenedor temporal de Composer. El directorio de trabajo de Ubuntu se montó en `/proyecto` dentro del contenedor. Los archivos generados quedaron guardados en `aplicacion/`.

```bash
cd ~/fct-hostalmanager

docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/proyecto" \
  --workdir /proyecto \
  composer:2 create-project laravel/laravel aplicacion "^13.0"
```

Este comando se ejecutó una sola vez, al iniciar el proyecto. La plantilla de Laravel quedó registrada en el commit `febe555`.

## 2. Instalación de Laravel Sail

Sail se incorporó como dependencia de desarrollo desde la carpeta de la aplicación.

```bash
cd ~/fct-hostalmanager/aplicacion

docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/proyecto" \
  --workdir /proyecto \
  composer:2 require --dev laravel/sail
```

En la instalación inicial, Composer instaló Sail 1.71.0 y registró la versión en `composer.lock`. Los ejemplos de esta guía utilizan `./vendor/bin/sail`, por lo que también funcionan cuando el usuario no tiene configurado el alias `sail`.

## 3. Configuración inicial de Docker y MariaDB

Desde `~/fct-hostalmanager/aplicacion` se generó el archivo `compose.yaml` con MariaDB como servicio de base de datos:

```bash
docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/proyecto" \
  --workdir /proyecto \
  --entrypoint php \
  composer:2 artisan sail:install --with=mariadb
```

La imagen inicial `mariadb:11` se ajustó a `mariadb:11.4` para utilizar la versión prevista en el diseño. El servicio ejecuta la comprobación `healthcheck.sh --connect --innodb_initialized`, que verifica la conexión y la inicialización de InnoDB.

En el primer arranque, Docker construyó la imagen `sail-8.5/app`, descargó MariaDB y creó la red `aplicacion_sail` y el volumen `aplicacion_sail-mariadb`. La red permite la comunicación entre contenedores. El volumen conserva los datos de MariaDB entre arranques.

Mailpit se incorporó posteriormente a la misma red para probar la confirmación de reservas por correo. Las imágenes declaradas en la configuración actual pueden consultarse desde `aplicacion/`:

```bash
docker compose config --images
```

## 4. Arranque habitual del entorno

Con Docker Desktop en ejecución y las dependencias del proyecto ya instaladas, se inician los servicios desde la terminal de Ubuntu:

```bash
cd ~/fct-hostalmanager/aplicacion
./vendor/bin/sail up -d
./vendor/bin/sail ps
```

La opción `-d` deja los contenedores en segundo plano. En el entorno verificado, `laravel.test` aparece en ejecución y los servicios `mariadb` y `mailpit` alcanzan el estado `healthy`.

La siguiente captura corresponde al primer arranque del proyecto, cuando todavía se utilizaban dos servicios:

![Primer arranque de Laravel y MariaDB con Sail, anterior a la incorporación de Mailpit](capturas/entorno/01-servicios-sail.png)

### Migraciones y acceso desde el navegador

Para aplicar las migraciones pendientes en la base de desarrollo:

```bash
./vendor/bin/sail artisan migrate
```

En la creación inicial, las migraciones incluían las tablas del framework, entre ellas `sessions`. Actualmente también se aplican las migraciones propias de HostalManager, incluidas las columnas que registran la caducidad y la confirmación de las reservas.

Al abrir `http://localhost`, la aplicación redirige a la búsqueda de habitaciones en `/disponibilidad`. La siguiente captura documenta la página de bienvenida que se verificó antes de incorporar esa ruta:

![Página de bienvenida de Laravel durante la instalación inicial](capturas/entorno/02-laravel-localhost.png)

## 5. Variables de entorno y base de datos de pruebas

`aplicacion/.env` contiene la configuración que utiliza la instalación local. `aplicacion/.env.example` sirve como plantilla compartida del proyecto. Las credenciales reales se configuran en `.env`.

| Configuración | Valor utilizado | Finalidad |
|---|---|---|
| `APP_URL` | `http://localhost` | Dirección base de HostalManager en el equipo de desarrollo. |
| `DB_HOST` | `mariadb` | Nombre del servicio de base de datos dentro de la red de Sail. |
| `DB_DATABASE` en desarrollo | `laravel` | Base utilizada al trabajar con el navegador o Tinker. |
| `DB_DATABASE` en `phpunit.xml` | `testing` | Base aislada para pruebas automáticas. |

`APP_URL` debe coincidir con la dirección que abre el navegador. En este proyecto, Docker publica Laravel en el puerto 80. Al generar desde Tinker un enlace temporal firmado, la configuración `APP_URL=http://localhost` produce un enlace que apunta a ese mismo servidor.

Después de cambiar `.env`, se limpia la caché de configuración:

```bash
./vendor/bin/sail artisan config:clear
```

Si Tinker ya estaba abierto, se sale con `exit` y se inicia una sesión nueva para que lea los cambios.

La separación entre `laravel` y `testing` se describe en [Base de datos de HostalManager](02_BASE_DE_DATOS.md). Para verificar qué base abre la aplicación durante las pruebas:

```bash
./vendor/bin/sail artisan test --filter=ConexionDePruebasTest
```

## 6. Configuración de Cloudflare Turnstile

El formulario público de reserva utiliza Cloudflare Turnstile para reducir los envíos automatizados. Laravel lee las variables de `aplicacion/.env` a través de `config/services.php`.

| Variable | Finalidad |
|---|---|
| `TURNSTILE_ENABLED` | Controla la activación del servicio en los entornos `local` y `testing`. |
| `TURNSTILE_SITE_KEY` | Clave pública utilizada por el componente del navegador. |
| `TURNSTILE_SECRET_KEY` | Clave privada que utiliza Laravel para validar el token con Cloudflare. |

Para simular una verificación satisfactoria en desarrollo se pueden utilizar las claves oficiales de prueba:

```dotenv
TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=1x00000000000000000000AA
TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA
```

Referencia: [Claves de prueba de Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/troubleshooting/testing/).

### Demostración local sin Internet

Con `APP_ENV=local`, Turnstile se puede desactivar temporalmente para realizar la demostración:

```dotenv
TURNSTILE_ENABLED=false
```

Después de guardar el cambio:

```bash
./vendor/bin/sail artisan config:clear
```

En entornos distintos de `local` y `testing`, la aplicación exige la verificación. Para un despliegue en producción se deben configurar las claves correspondientes al dominio.

## 7. Configuración del correo local con Mailpit

Mailpit permite recorrer el flujo completo de confirmación desde el equipo de desarrollo. Laravel envía el mensaje al contenedor mediante SMTP y el huésped de prueba lo abre en una bandeja accesible desde el navegador.

### Servicio en Docker Compose

El servicio `mailpit` se encuentra en `aplicacion/compose.yaml`, al mismo nivel que `laravel.test` y `mariadb` dentro de `services`:

```yaml
    mailpit:
        image: "axllent/mailpit:latest"
        ports:
            - "127.0.0.1:8025:8025"
        networks:
            - sail
```

Los dos puertos tienen funciones diferentes:

| Origen | Destino | Uso |
|---|---|---|
| Contenedor de Laravel | `mailpit:1025` | Entregar los correos al servidor SMTP de Mailpit. |
| Navegador del equipo | `http://localhost:8025` | Abrir la bandeja y leer los correos capturados. |

Laravel utiliza `mailpit` como nombre de servidor porque ambos contenedores pertenecen a la red `sail`. Dentro del contenedor de Laravel, `localhost` apunta al propio contenedor. El puerto SMTP `1025` es accesible en la red interna. El puerto `8025` se publica en `127.0.0.1` para consultar la bandeja desde el equipo local.

### Configuración SMTP de Laravel

El bloque de correo de `aplicacion/.env` y la configuración de ejemplo de `aplicacion/.env.example` son:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="reservas@hostalmanager.test"
MAIL_FROM_NAME="${APP_NAME}"
```

`MAIL_FROM_NAME` toma el nombre configurado en `APP_NAME`. En la prueba local, el remitente visible fue **HostalManager**. Las direcciones con dominio `.test` permiten utilizar datos ficticios durante la demostración.

### Comprobar la conexión desde Tinker

Desde `aplicacion/`, abre una sesión de Tinker:

```bash
./vendor/bin/sail artisan tinker
```

Comprueba que Laravel ha leído el transporte y el servidor esperados:

```php
config('mail.default');           // smtp
config('mail.mailers.smtp.host'); // mailpit
```

Envía un mensaje de texto plano:

```php
Mail::raw('Correo de prueba enviado desde HostalManager.', function ($message) {
    $message->to('manuel@example.test')
        ->subject('Prueba de correo electrónico - HostalManager');
});
```

Abre `http://localhost:8025` y comprueba el destinatario, el remitente, el asunto y el contenido. Esta prueba verifica la comunicación entre Laravel y Mailpit. Para comprobar también la plantilla y el enlace firmado, se realiza una solicitud desde el formulario de habitaciones, como se describe en [Reserva desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md).

## 8. Comprobaciones antes de la defensa

| Comprobación | Resultado esperado |
|---|---|
| Ejecutar `./vendor/bin/sail ps` | Laravel, MariaDB y Mailpit están en ejecución. |
| Abrir `http://localhost/disponibilidad` | Se muestra el formulario de búsqueda con los estilos cargados. |
| Abrir `http://localhost:8025` | Se puede consultar la bandeja local de Mailpit. |
| Solicitar una habitación con un correo ficticio | La aplicación informa de que la solicitud está pendiente y el mensaje aparece en Mailpit. |
| Abrir **Revisar mi reserva** desde el correo | El enlace abre HostalManager en `http://localhost` y muestra los datos de la solicitud. |
| Pulsar **Confirmar reserva** dentro de los diez minutos | La aplicación confirma la reserva y muestra su número de referencia. |

Para realizar la demostración sin Internet, el equipo debe tener preparadas las imágenes de Docker, las dependencias, los recursos de la interfaz y los datos de prueba. En el entorno local se puede desactivar Turnstile según el apartado 6. El correo se consulta en Mailpit desde el mismo equipo.

### Alcance de la verificación

El arranque con los tres servicios, la conexión SMTP y el recorrido de una reserva hasta su confirmación se verificaron en el entorno de desarrollo existente. La batería completa ejecutada el 12 de diciembre de 2026 finalizó con **24 pruebas superadas y 105 aserciones**.

Queda pendiente ensayar la puesta en marcha desde un clon limpio y verificar la secuencia completa de recuperación de dependencias, preparación de `.env`, carga de datos y recursos de la interfaz.