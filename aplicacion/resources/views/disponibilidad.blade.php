<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Disponibilidad de habitaciones · Hotel Restaurante Las Vegas</title>

    @vite('resources/css/hostalmanager.css')
</head>

<body class="d-flex flex-column min-vh-100 pagina-disponibilidad">
    <header class="bg-white border-bottom px-3 py-2 text-center">
        <span class="fw-semibold">Hotel Restaurante Las Vegas</span>
    </header>

    <main class="container-md flex-grow-1 px-3 py-4">
        <h1 class="h4 mb-3">Busca tu habitación</h1>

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

        @if ($errors->any())
            <ul class="alert alert-danger list-unstyled" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="GET" action="{{ route('disponibilidad') }}" class="row g-2">
            <div class="col-12 col-md-6">
                <label for="entrada" class="form-label mb-1">Entrada</label>
                <input
                    type="date"
                    id="entrada"
                    name="entrada"
                    class="form-control"
                    value="{{ old('entrada', request('entrada')) }}"
                    required
                >
            </div>

            <div class="col-12 col-md-6">
                <label for="salida" class="form-label mb-1">Salida</label>
                <input
                    type="date"
                    id="salida"
                    name="salida"
                    class="form-control"
                    value="{{ old('salida', request('salida')) }}"
                    required
                >
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary w-100">
                    Buscar habitaciones
                </button>
            </div>
        </form>

        @isset($disponibles)
            <section class="mt-4" aria-labelledby="titulo-resultados">
                <h2 id="titulo-resultados" class="h5 mb-2">
                    Habitaciones disponibles
                </h2>

                <p class="small text-body-secondary mb-3">
                    Del {{ \Carbon\Carbon::parse(request('entrada'))->format('d/m/Y') }}
                    al {{ \Carbon\Carbon::parse(request('salida'))->format('d/m/Y') }}
                </p>

                @if (count($disponibles) === 0)
                    <p class="alert alert-secondary">
                        No hay habitaciones disponibles para estas fechas.
                        Prueba con otras fechas.
                    </p>
                @else
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        @foreach ($disponibles as $habitacion)
                            <li class="card">
                                <div class="card-body">
                                    <h3 class="h6 mb-2">
                                        Habitación {{ $habitacion->number }}
                                    </h3>

                                    <a
                                        class="btn btn-primary w-100"
                                        href="{{ route('reservas.create', [
                                            'habitacionId' => $habitacion->id,
                                            'entrada' => request('entrada'),
                                            'salida' => request('salida'),
                                        ]) }}"
                                    >
                                        Reservar<span class="visually-hidden"> habitación {{ $habitacion->number }}</span>
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endisset
    </main>
</body>
</html>