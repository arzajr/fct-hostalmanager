<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reservar habitación</title>
</head>
<body>
    <h1>Reservar habitación {{ $habitacion->number }}</h1>

    <p>Entrada: {{ $fechas['entrada'] }}</p>
    <p>Salida: {{ $fechas['salida'] }}</p>
    <p>Precio total: <strong>{{ number_format($total, 2, ',', '.') }} €</strong></p>

<form method="POST" action="{{ route('reservas.store', ['habitacionId' => $habitacion->id]) }}">
    @csrf

    <input type="hidden" name="entrada" value="{{ $fechas['entrada'] }}">
    <input type="hidden" name="salida" value="{{ $fechas['salida'] }}">

        <fieldset>
        <legend>Datos del huésped</legend>

        <p>
            <label for="first_name">Nombre</label><br>
            <input type="text" id="first_name" name="first_name"
                maxlength="100" autocomplete="given-name" required>
        </p>

        <p>
            <label for="last_name">Apellidos</label><br>
            <input type="text" id="last_name" name="last_name"
                maxlength="150" autocomplete="family-name" required>
        </p>

        <p>
            <label for="email">Correo electrónico</label><br>
            <input type="email" id="email" name="email"
                maxlength="255" autocomplete="email" required>
        </p>

        <p>
            <label for="phone">Teléfono</label><br>
            <input type="tel" id="phone" name="phone"
                maxlength="30" autocomplete="tel" required>
        </p>
    </fieldset>

    <button type="submit">Confirmar reserva</button>
</form>

    <a href="{{ route('disponibilidad', $fechas) }}">Volver a la búsqueda</a>
</body>
</html>