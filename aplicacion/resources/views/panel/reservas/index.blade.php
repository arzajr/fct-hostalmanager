<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservas de recepción · HostalManager</title>
</head>

<body>
    <main>
        <h1>Reservas del establecimiento</h1>
        <a href="{{ route('panel.habitaciones.index') }}">Ver habitaciones</a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Cerrar sesión</button>
        </form>

        @if (session('confirmacion'))
        <p role="status">{{ session('confirmacion') }}</p>
        @endif

        @if (session('aviso'))
        <p role="alert">{{ session('aviso') }}</p>
        @endif

        <table>
            <thead>
                <tr>
                    <th scope="col">Reserva</th>
                    <th scope="col">Habitación</th>
                    <th scope="col">Huésped</th>
                    <th scope="col">Contacto</th>
                    <th scope="col">Entrada</th>
                    <th scope="col">Salida</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Precio total</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservas as $reserva)
                <tr>
                    <td>{{ $reserva->id }}</td>
                    <td>{{ $reserva->room_number }}</td>
                    <td>{{ $reserva->first_name }} {{ $reserva->last_name }}</td>
                    <td>
                        {{ $reserva->phone }}<br>
                        {{ $reserva->email }}
                    </td>
                    <td>{{ $reserva->check_in }}</td>
                    <td>{{ $reserva->check_out }}</td>
                    <td>{{ $reserva->status }}</td>
                    <td>{{ number_format($reserva->total_price, 2, ',', '.') }} €</td>
                    <td>
                        @if (in_array($reserva->status, ['pending', 'confirmed'], true))
                        <form method="POST"
                            action="{{ route('panel.reservas.cancelar', ['reservaId' => $reserva->id]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit">Cancelar</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9">Todavía no hay reservas en este establecimiento.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </main>
</body>

</html>