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

    @if ($errors->has('entrada') || $errors->has('salida'))
    <div role="alert">
        <p>Revisa las fechas de la estancia.</p>
        <ul>
            @error('entrada')
            <li>{{ $message }}</li>
            @enderror
            @error('salida')
            <li>{{ $message }}</li>
            @enderror
        </ul>
        <a href="{{ route('disponibilidad', $fechas) }}">Corregir las fechas en la búsqueda</a>
    </div>
    @endif

    <form method="POST" action="{{ route('reservas.store', ['habitacionId' => $habitacion->id]) }}">
        @csrf

        <input type="hidden" name="entrada" value="{{ $fechas['entrada'] }}">
        <input type="hidden" name="salida" value="{{ $fechas['salida'] }}">

        <fieldset>
            <legend>Datos del huésped</legend>

            <p>
                <label for="first_name">Nombre</label><br>
                <input type="text" id="first_name" name="first_name"
                    value="{{ old('first_name') }}"
                    maxlength="100" autocomplete="given-name" required
                    @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>

                @error('first_name')
                <span id="first_name-error">{{ $message }}</span>
                @enderror
            </p>

            <p>
                <label for="last_name">Apellidos</label><br>
                <input type="text" id="last_name" name="last_name"
                    value="{{ old('last_name') }}"
                    maxlength="150" autocomplete="family-name" required
                    @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>

                @error('last_name')
                <span id="last_name-error">{{ $message }}</span>
                @enderror
            </p>

            <p>
                <label for="email">Correo electrónico</label><br>
                <input type="email" id="email" name="email"
                    value="{{ old('email') }}"
                    maxlength="255" autocomplete="email" required
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>

                @error('email')
                <span id="email-error">{{ $message }}</span>
                @enderror
            </p>

            <p>
                <label for="phone">Teléfono</label><br>
                <input type="tel" id="phone" name="phone"
                    value="{{ old('phone') }}"
                    maxlength="30" autocomplete="tel" required
                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>

                @error('phone')
                <span id="phone-error">{{ $message }}</span>
                @enderror
            </p>
        </fieldset>

        <button type="submit">Confirmar reserva</button>
    </form>

    <a href="{{ route('disponibilidad', $fechas) }}">Volver a la búsqueda</a>
</body>

</html>