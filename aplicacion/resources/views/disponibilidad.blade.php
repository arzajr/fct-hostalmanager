<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Disponibilidad de habitaciones</title>
</head>

<body>
    <h1>Consultar disponibilidad · Hotel Restaurante Las Vegas</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="GET" action="{{ route('disponibilidad') }}">
        <label for="entrada">Entrada</label>
        <input type="date" id="entrada" name="entrada"
            value="{{ old('entrada', request('entrada')) }}" required>

        <label for="salida">Salida</label>
        <input type="date" id="salida" name="salida"
            value="{{ old('salida', request('salida')) }}" required>

        <button type="submit">Buscar</button>
    </form>

    @isset($disponibles)
    <h2>Habitaciones disponibles</h2>

    @if (count($disponibles) === 0)
        <p>No hay habitaciones disponibles para estas fechas.</p>
    @else
        <ul>
            @foreach ($disponibles as $numero)
                <li>Habitación {{ $numero }}</li>
            @endforeach
        </ul>
    @endif
@endisset

</body>

</html>