<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Enlace de confirmación no válido · Hotel Restaurante Las Vegas</title>
    @vite('resources/css/hostalmanager.css')
</head>
<body>
    <main class="container py-4">
        <h1>Este enlace ha caducado o no es válido</h1>

        <p>
            Puedes volver a consultar la disponibilidad para las fechas de tu estancia.
        </p>

        <a href="{{ route('disponibilidad') }}" class="btn btn-primary">
            Consultar disponibilidad
        </a>
    </main>
</body>
</html>