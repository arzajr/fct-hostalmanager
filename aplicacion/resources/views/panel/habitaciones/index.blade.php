<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Habitaciones de recepción · HostalManager</title>
</head>

<body>
    <main>
        <h1>Habitaciones del establecimiento</h1>

        <a href="{{ route('panel.reservas.index') }}">Ver reservas</a>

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

        @error('operational_status')
        <p role="alert">{{ $message }}</p>
        @enderror

        <table>
            <thead>
                <tr>
                    <th scope="col">Número</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($habitaciones as $habitacion)
                <tr>
                    <td>{{ $habitacion->number }}</td>
                    <td>{{ $habitacion->room_type_name }}</td>
                    <td>{{ $habitacion->operational_status === 'maintenance' ? 'En mantenimiento' : 'Activa' }}</td>
                    <td>
                        <form method="POST"
                            action="{{ route('panel.habitaciones.actualizarEstado', ['habitacionId' => $habitacion->id]) }}">
                            @csrf
                            @method('PATCH')

                            @if ($habitacion->operational_status === 'active')
                            <button type="submit" name="operational_status" value="maintenance">
                                Poner en mantenimiento
                            </button>
                            @else
                            <button type="submit" name="operational_status" value="active">
                                Volver a activar
                            </button>
                            @endif
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4">Todavía no hay habitaciones en este establecimiento.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </main>
</body>

</html>