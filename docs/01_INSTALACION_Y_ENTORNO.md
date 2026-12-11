# Instalación y entorno de HostalManager

HostalManager se ejecuta en un entorno local de desarrollo con Ubuntu en WSL y Docker Desktop. Laravel Sail gestiona dos servicios definidos en `aplicacion/compose.yaml`.

| Servicio | Función | Entorno utilizado |
|---|---|---|
| `laravel.test` | Ejecuta la aplicación Laravel 13 y atiende las peticiones del navegador. | PHP 8.5 |
| `mariadb` | Almacena los datos de la aplicación. | MariaDB 11.4 |

## 1. Creación inicial de la aplicación

Creé la aplicación desde la raíz del repositorio utilizando un contenedor temporal de Composer. El directorio de trabajo de Ubuntu se montó en `/proyecto` dentro del contenedor, por lo que los archivos generados quedaron guardados en `aplicacion/`.

```bash
cd ~/fct-hostalmanager && docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/proyecto" \
  --workdir /proyecto \
  composer:2 create-project laravel/laravel aplicacion "^13.0"
```

Este comando se ejecutó una sola vez al crear el proyecto. La plantilla de Laravel quedó registrada en el commit `febe555`.

## 2. Instalación de Laravel Sail

Desde la carpeta de la aplicación, añadí Sail como dependencia de desarrollo mediante Composer.

```bash
cd ~/fct-hostalmanager/aplicacion && docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/proyecto" \
  --workdir /proyecto \
  composer:2 require --dev laravel/sail
```

Composer instaló Sail 1.71.0 y registró la versión en `composer.lock`.

## 3. Configuración de Laravel y MariaDB

Desde `~/fct-hostalmanager/aplicacion`, ejecuté Artisan para generar el archivo `compose.yaml` e incluir MariaDB como servicio de base de datos.

```bash
docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/proyecto" \
  --workdir /proyecto \
  --entrypoint php \
  composer:2 artisan sail:install --with=mariadb
```

En `compose.yaml`, cambié la imagen generada `mariadb:11` por `mariadb:11.4` para utilizar la versión prevista en el diseño. Comprobé las imágenes configuradas con:

```bash
docker compose config --images
```

La salida mostró `mariadb:11.4` y `sail-8.5/app`. El servicio de MariaDB incluía la comprobación `healthcheck.sh --connect --innodb_initialized`, que verifica que el servidor acepta conexiones y que InnoDB ha terminado de inicializarse.

## 4. Primer arranque del entorno

Con Docker Desktop en ejecución, inicié los servicios desde la carpeta de la aplicación. La opción `-d` deja los contenedores funcionando en segundo plano.

```bash
cd ~/fct-hostalmanager/aplicacion
./vendor/bin/sail up -d
```

En el primer arranque, Docker construyó la imagen de Laravel, descargó la de MariaDB y creó la red `aplicacion_sail` y el volumen `aplicacion_sail-mariadb`. La red permite la comunicación entre los servicios y el volumen conserva los datos de MariaDB.

Comprobé el estado de los contenedores con:

```bash
./vendor/bin/sail ps
```

El servicio `laravel.test` apareció como `Up`, con el puerto 80 publicado en el equipo. MariaDB apareció como `Up (healthy)`.

![Estado de los contenedores de Laravel y MariaDB tras el arranque](capturas/entorno/01-servicios-sail.png)

## 5. Migraciones iniciales y acceso desde el navegador

Con los contenedores en ejecución, ejecuté las migraciones pendientes. En ese momento, el proyecto solo contenía las migraciones iniciales de Laravel, entre ellas la que crea la tabla sessions.

```bash
./vendor/bin/sail artisan migrate
```

Abrí `http://localhost` en el navegador y comprobé que se mostraba la página de bienvenida de Laravel.

![Página de bienvenida de Laravel en localhost tras ejecutar las migraciones](capturas/entorno/02-laravel-localhost.png)

## Estado de la verificación

Esta secuencia se verificó en el entorno donde se creó la aplicación. Queda pendiente ensayar la instalación desde un clon limpio y completar los pasos para recuperar las dependencias y preparar el archivo `.env` a partir de `.env.example`.

## 6. Configuración de Cloudflare Turnstile

HostalManager integra Cloudflare Turnstile en el formulario público de reserva para reducir los envíos automatizados.

La configuración se realiza mediante las siguientes variables de entorno en `aplicacion/.env`:

```dotenv
TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
```

| Variable | Finalidad |
|---|---|
| `TURNSTILE_ENABLED` | Controla la activación del servicio en los entornos local y de pruebas. |
| `TURNSTILE_SITE_KEY` | Clave pública utilizada por el componente de verificación del navegador. |
| `TURNSTILE_SECRET_KEY` | Clave privada utilizada por Laravel para validar el token con Cloudflare. |

Las variables se centralizan en `config/services.php`.

### Desarrollo local

Cloudflare proporciona [claves oficiales de prueba](https://developers.cloudflare.com/turnstile/troubleshooting/testing/) compatibles con `localhost`.

Para simular una verificación satisfactoria se pueden utilizar los siguientes valores:

```dotenv
TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=1x00000000000000000000AA
TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA
```

### Ejecución sin conexión a Internet

En el entorno local se puede desactivar temporalmente Turnstile para realizar demostraciones sin depender de servicios externos.

```dotenv
TURNSTILE_ENABLED=false
```

Después de modificar la configuración, se puede limpiar la caché desde `aplicacion/`:

```bash
sail artisan config:clear
```

En los entornos distintos de `local` y `testing`, la aplicación exige la verificación independientemente del valor de `TURNSTILE_ENABLED`. Para producción se deben configurar las claves reales correspondientes al dominio de la aplicación.