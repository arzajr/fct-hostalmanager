<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Habitaciones de recepción · HostalManager</title>
    @vite('resources/css/hostalmanager.css')
</head>

<body class="bg-light">
    <header class="bg-white border-bottom">
        <div class="container py-2 d-flex align-items-center justify-content-between gap-2">
            <span class="fw-semibold">HostalManager</span>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </header>

    <main class="container py-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h1 class="h4 mb-0">Habitaciones del establecimiento</h1>

            <a class="btn btn-volver" href="{{ route('panel.reservas.index') }}">
                Ver reservas
            </a>
        </div>

        @if (session('confirmacion'))
            <p class="alert alert-success" role="status">
                {{ session('confirmacion') }}
            </p>
        @endif

        @if (session('aviso'))
            <p class="alert alert-warning" role="alert">
                {{ session('aviso') }}
            </p>
        @endif

        @error('operational_status')
            <p class="alert alert-danger" role="alert">{{ $message }}</p>
        @enderror

        <div class="row g-3">
            @forelse ($habitaciones as $habitacion)
                @php
                    $activa = $habitacion->operational_status === 'active';
                @endphp

                <div class="col-12 col-lg-6">
                    <article class="card h-100">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h2 class="h5 mb-0">Habitación {{ $habitacion->number }}</h2>

                                <span class="badge {{ $activa ? 'text-bg-success' : 'text-bg-warning' }}">
                                    {{ $activa ? 'Activa' : 'En mantenimiento' }}
                                </span>
                            </div>

                            <p class="text-body-secondary mb-0">
                                Tipo: {{ $habitacion->room_type_name }}
                            </p>
                        </div>

                        <div class="card-footer bg-white">
                            <form
                                method="POST"
                                action="{{ route('panel.habitaciones.actualizarEstado', ['habitacionId' => $habitacion->id]) }}"
                            >
                                @csrf
                                @method('PATCH')

                                <button
                                    type="submit"
                                    name="operational_status"
                                    value="{{ $activa ? 'maintenance' : 'active' }}"
                                    class="btn {{ $activa ? 'btn-outline-secondary' : 'btn-primary' }} w-100"
                                >
                                    {{ $activa ? 'Poner en mantenimiento' : 'Volver a activar' }}
                                    <span class="visually-hidden">habitación {{ $habitacion->number }}</span>
                                </button>
                            </form>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <p class="alert alert-secondary">
                        Todavía no hay habitaciones en este establecimiento.
                    </p>
                </div>
            @endforelse
        </div>
    </main>
</body>
</html>