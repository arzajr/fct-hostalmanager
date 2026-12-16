<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Disponibilidad de habitaciones · Hotel Restaurante Las Vegas</title>

    @vite([
    'resources/css/hostalmanager.css',
    'resources/js/app.js'
    ])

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
            <div class="col-12 col-md-4">
                <label for="entrada" class="form-label mb-1">Entrada</label>
                <input
                    type="date"
                    id="entrada"
                    name="entrada"
                    class="form-control"
                    value="{{ old('entrada', request('entrada')) }}"
                    required>
            </div>

            <div class="col-12 col-md-4">
                <label for="salida" class="form-label mb-1">Salida</label>
                <input
                    type="date"
                    id="salida"
                    name="salida"
                    class="form-control"
                    value="{{ old('salida', request('salida')) }}"
                    required>
            </div>

            <div class="col-12 col-md-4">
                <label for="huespedes" class="form-label mb-1">
                    Huéspedes
                </label>
                <input
                    type="number"
                    id="huespedes"
                    name="huespedes"
                    class="form-control"
                    min="1"
                    step="1"
                    value="{{ old('huespedes', request('huespedes', 1)) }}"
                    required>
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
                · {{ $numeroHuespedes }}
                {{ $numeroHuespedes === 1 ? 'huésped' : 'huéspedes' }}

                · {{ $numeroNoches }}
                {{ $numeroNoches === 1 ? 'noche' : 'noches' }}
            </p>

            @if (count($disponibles) === 0)
            <p class="alert alert-secondary">
                No hay habitaciones disponibles para las fechas
                y el número de huéspedes seleccionados.

                @isset($reintentarDesde)
                Hay solicitudes pendientes de confirmación.
                Puedes volver a consultar la disponibilidad a partir de las
                {{ \Carbon\Carbon::parse($reintentarDesde)->timezone('Europe/Madrid')->format('H:i:s') }}.
                @else
                Prueba con otras fechas.
                @endisset
            </p>
            @else
            <ul class="list-unstyled d-grid gap-4 mb-0">
                @foreach ($disponibles as $habitacion)
                <li class="card tarjeta-habitacion overflow-hidden">
                    <div class="row g-0">

                        {{-- Galería de fotografías --}}
                        <div class="col-12 col-lg-4">
                            @if ($habitacion->imagenes->isNotEmpty())
                            <div
                                id="galeria-{{ $habitacion->id }}"
                                class="carousel slide galeria-habitacion h-100"
                                role="region"
                                aria-label="Fotografías de la habitación {{ $habitacion->number }}">
                                <div class="carousel-inner h-100">
                                    @foreach ($habitacion->imagenes as $imagen)
                                    <div class="carousel-item h-100 {{ $loop->first ? 'active' : '' }}">
                                        <button
                                            type="button"
                                            class="btn-ampliar-foto"
                                            data-habitacion="{{ $habitacion->number }}"
                                            aria-label="Ampliar fotografía {{ $loop->iteration }} de la habitación {{ $habitacion->number }}. {{ $imagen->alt_text }}"
                                            aria-haspopup="dialog">
                                            <img
                                                src="{{ asset($imagen->path) }}"
                                                alt="{{ $imagen->alt_text }}"
                                                class="d-block w-100 foto-habitacion"
                                                width="750"
                                                height="500"
                                                loading="lazy">
                                        </button>
                                    </div>
                                    @endforeach
                                </div>

                                @if ($habitacion->imagenes->count() > 1)
                                <button
                                    class="carousel-control-prev"
                                    type="button"
                                    data-bs-target="#galeria-{{ $habitacion->id }}"
                                    data-bs-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Fotografía anterior</span>
                                </button>

                                <button
                                    class="carousel-control-next"
                                    type="button"
                                    data-bs-target="#galeria-{{ $habitacion->id }}"
                                    data-bs-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Fotografía siguiente</span>
                                </button>

                                <div class="carousel-indicators">
                                    @foreach ($habitacion->imagenes as $imagen)
                                    <button
                                        type="button"
                                        data-bs-target="#galeria-{{ $habitacion->id }}"
                                        data-bs-slide-to="{{ $loop->index }}"
                                        class="{{ $loop->first ? 'active' : '' }}"
                                        @if ($loop->first) aria-current="true" @endif
                                        aria-label="Fotografía {{ $loop->iteration }}"
                                        ></button>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            @else
                            <div class="sin-fotografia d-flex align-items-center justify-content-center h-100">
                                <span class="text-body-secondary">
                                    Fotografía no disponible
                                </span>
                            </div>
                            @endif
                        </div>

                        {{-- Información de la habitación --}}
                        <div class="col-12 col-lg-5">
                            <div class="card-body p-4">

                                <h3 class="h5 fw-semibold mb-2">
                                    Habitación {{ $habitacion->number }} · {{ $habitacion->tipo }}
                                </h3>

                                <p class="small text-body-secondary mb-3">
                                    Capacidad máxima: {{ $habitacion->capacity }}
                                    {{ (int) $habitacion->capacity === 1 ? 'huésped' : 'huéspedes' }}
                                </p>

                                @if ($habitacion->descripcion_general)
                                <p class="mb-2">
                                    {{ $habitacion->descripcion_general }}
                                </p>
                                @endif

                                @if ($habitacion->descripcion_individual)
                                <p class="mb-3">
                                    {{ $habitacion->descripcion_individual }}
                                </p>
                                @endif

                                @if ($habitacion->servicios->isNotEmpty())
                                <h4 class="h6 fw-semibold mb-2">
                                    Servicios y equipamiento
                                </h4>

                                <ul class="list-unstyled d-flex flex-wrap gap-2 mb-0">
                                    @foreach ($habitacion->servicios as $servicio)
                                    <li @class([ 'etiqueta-servicio' , 'servicio-destacado'=> $servicio->destacado,
                                        ])>
                                        {{ $servicio->name }}
                                    </li>
                                    @endforeach
                                </ul>
                                @endif

                            </div>
                        </div>

                        {{-- Precio y reserva --}}
                        <div class="col-12 col-lg-3">
                            <div class="resumen-precio h-100 d-flex flex-column justify-content-center p-4">

                                <p class="small text-body-secondary mb-1">
                                    Precio total de la estancia
                                </p>

                                <p class="fw-semibold fs-2 mb-0 precio-habitacion">
                                    {{ number_format($habitacion->precio_total, 2, ',', '.') }} €
                                </p>

                                <p class="small text-body-secondary mb-3">
                                    {{ $numeroNoches }}
                                    {{ $numeroNoches === 1 ? 'noche' : 'noches' }}
                                    · {{ $numeroHuespedes }}
                                    {{ $numeroHuespedes === 1 ? 'huésped' : 'huéspedes' }}
                                </p>

                                <a
                                    class="btn btn-primary w-100"
                                    href="{{ route('reservas.create', [
                                'habitacionId' => $habitacion->id,
                                'entrada' => request('entrada'),
                                'salida' => request('salida'),
                                'huespedes' => $numeroHuespedes,
                            ]) }}">
                                    Reservar
                                    <span class="visually-hidden">
                                        habitación {{ $habitacion->number }}
                                    </span>
                                </a>

                            </div>
                        </div>

                    </div>
                </li>
                @endforeach
            </ul>
            <
                @endif
                </section>
                @endisset
    </main>

    {{-- Galería ampliada de fotografías --}}
    <dialog
        id="visor-fotografias"
        aria-labelledby="titulo-visor">
        <div class="cabecera-visor">
            <h2 id="titulo-visor" class="h6 mb-0"></h2>

            <button
                type="button"
                id="cerrar-visor"
                class="btn-cerrar-visor"
                aria-label="Cerrar galería"
                autofocus>
                &times;
            </button>
        </div>

        <div class="contenido-visor">
            <button
                type="button"
                id="foto-anterior"
                class="control-visor anterior"
                aria-label="Fotografía anterior">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>

            <div id="carrusel-visor" class="carousel slide">
                <div class="carousel-inner" id="imagenes-visor"></div>
            </div>

            <button
                type="button"
                id="foto-siguiente"
                class="control-visor siguiente"
                aria-label="Fotografía siguiente">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        </div>

        <p
            id="contador-fotografias"
            class="text-center small mb-0 py-3"
            aria-live="polite"></p>
    </dialog>

</body>

</html>