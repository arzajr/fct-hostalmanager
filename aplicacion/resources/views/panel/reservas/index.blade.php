<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservas de recepción · HostalManager</title>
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
            <h1 class="h4 mb-0">Reservas del establecimiento</h1>

            <a class="btn btn-volver" href="{{ route('panel.habitaciones.index') }}">
                Ver habitaciones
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

        @php
        $ahora = now();

        $estados = [
        'pending' => ['Pendiente', 'text-bg-warning'],
        'confirmed' => ['Confirmada', 'text-bg-success'],
        'cancelled' => ['Cancelada', 'text-bg-danger'],
        'expired' => ['Caducada', 'text-bg-secondary'],
        ];
        @endphp

        <div class="row g-3">
            @forelse ($reservas as $reserva)
            @php
            $estadoVisible = $reserva->status;

            if (
            $estadoVisible === 'pending'
            && $reserva->confirmation_expires_at !== null
            && \Carbon\Carbon::parse($reserva->confirmation_expires_at)->lessThanOrEqualTo($ahora)
            ) {
            $estadoVisible = 'expired';
            }

            [$estado, $colorEstado] = $estados[$estadoVisible]
            ?? [$estadoVisible, 'text-bg-secondary'];
            @endphp

            <div class="col-12 col-lg-6">
                <article class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="small text-body-secondary">
                                Reserva #{{ $reserva->id }}
                            </span>

                            <span class="badge {{ $colorEstado }}">{{ $estado }}</span>
                        </div>

                        <h2 class="h5 mb-1 text-break">
                            {{ $reserva->first_name }} {{ $reserva->last_name }}
                        </h2>

                        <p class="mb-3">
                            Habitación {{ $reserva->room_number }}
                            ·
                            {{ $reserva->guest_count }}
                            {{ (int) $reserva->guest_count === 1 ? 'huésped' : 'huéspedes' }}
                        </p>

                        <dl class="row mb-0">
                            <dt class="col-5">Entrada</dt>
                            <dd class="col-7 text-end">
                                <time datetime="{{ $reserva->check_in }}">
                                    {{ \Carbon\Carbon::parse($reserva->check_in)->format('d/m/Y') }}
                                </time>
                            </dd>

                            <dt class="col-5">Salida</dt>
                            <dd class="col-7 text-end">
                                <time datetime="{{ $reserva->check_out }}">
                                    {{ \Carbon\Carbon::parse($reserva->check_out)->format('d/m/Y') }}
                                </time>
                            </dd>

                            <dt class="col-5">Precio total</dt>
                            <dd class="col-7 text-end fw-semibold">
                                {{ number_format($reserva->total_price, 2, ',', '.') }} €
                            </dd>
                        </dl>

                        <div class="border-top pt-2 mt-1">
                            <h3 class="h6 mb-1">Contacto</h3>

                            <a class="d-block text-break" href="tel:{{ $reserva->phone }}">
                                {{ $reserva->phone }}
                            </a>

                            <a class="d-block text-break" href="mailto:{{ $reserva->email }}">
                                {{ $reserva->email }}
                            </a>
                        </div>
                    </div>

                    @if (in_array($estadoVisible, ['pending', 'confirmed'], true))
                    <div class="card-footer bg-white">
                        <form method="POST"
                            action="{{ route('panel.reservas.cancelar', ['reservaId' => $reserva->id]) }}">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-outline-danger w-100">
                                Cancelar reserva<span class="visually-hidden"> #{{ $reserva->id }}</span>
                            </button>
                        </form>
                    </div>
                    @endif
                </article>
            </div>
            @empty
            <div class="col-12">
                <p class="alert alert-secondary">
                    Todavía no hay reservas en este establecimiento.
                </p>
            </div>
            @endforelse
        </div>
    </main>
</body>

</html>