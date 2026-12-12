<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitud de reserva · Hotel Restaurante Las Vegas</title>
    @vite('resources/css/hostalmanager.css')
</head>

<body>
    <main class="container py-4">
        <h1>Solicitud de reserva n.º {{ $reserva->id }}</h1>

        <dl>
            <dt>Habitación</dt>
            <dd>{{ $reserva->numero_habitacion }}</dd>

            <dt>Entrada</dt>
            <dd>{{ \Carbon\Carbon::parse($reserva->check_in)->format('d/m/Y') }}</dd>

            <dt>Salida</dt>
            <dd>{{ \Carbon\Carbon::parse($reserva->check_out)->format('d/m/Y') }}</dd>

            <dt>Precio total</dt>
            <dd>{{ number_format($reserva->total_price, 2, ',', '.') }} €</dd>
        </dl>

        @if ($puedeConfirmar)
        <form method="POST" action="{{ request()->fullUrl() }}">
            @csrf

            <button type="submit" class="btn btn-primary">
                Confirmar reserva
            </button>
        </form>
        @endif
    </main>
</body>

</html>