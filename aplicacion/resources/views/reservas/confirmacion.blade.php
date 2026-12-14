<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitud de reserva · Hotel Restaurante Las Vegas</title>
    @vite('resources/css/hostalmanager.css')
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <header class="bg-white border-bottom px-3 py-2 text-center">
        <span class="fw-semibold">Hotel Restaurante Las Vegas</span>
    </header>

    <main class="container flex-grow-1 px-3 py-4 py-md-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">

                <div class="card border shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">

                        <div class="text-center mb-4">
                            @if ($puedeConfirmar)
                            <span class="badge rounded-pill text-bg-warning mb-3">
                                Pendiente de confirmación
                            </span>

                            <h1 class="h4 fw-bold mb-2">
                                Confirma tu reserva
                            </h1>

                            <p class="text-body-secondary mb-0">
                                Revisa los datos de tu estancia antes de continuar.
                            </p>

                            @elseif ($reserva->status === 'confirmed')
                            <span class="badge rounded-pill text-bg-success mb-3">
                                Confirmada
                            </span>

                            <h1 class="h4 fw-bold mb-2">
                                Tu reserva está confirmada
                            </h1>

                            <p class="text-body-secondary mb-0">
                                No necesitas realizar ninguna acción adicional.
                            </p>

                            @elseif ($reserva->status === 'cancelled')
                            <span class="badge rounded-pill text-bg-secondary mb-3">
                                Cancelada
                            </span>

                            <h1 class="h4 fw-bold mb-2">
                                Reserva cancelada
                            </h1>

                            <p class="text-body-secondary mb-0">
                                Esta reserva ha sido cancelada.
                            </p>

                            @else
                            <span class="badge rounded-pill text-bg-danger mb-3">
                                Caducada
                            </span>

                            <h1 class="h4 fw-bold mb-2">
                                El plazo de confirmación ha finalizado
                            </h1>

                            <p class="text-body-secondary mb-0">
                                Vuelve a consultar la disponibilidad para realizar
                                una nueva solicitud.
                            </p>
                            @endif
                        </div>

                        <section class="bg-light border rounded-3 p-3"
                            aria-labelledby="resumen-estancia">

                            <div class="d-flex flex-wrap justify-content-between
                                align-items-center gap-2 mb-3">

                                <h2 class="h6 fw-bold mb-0" id="resumen-estancia">
                                    Resumen de tu estancia
                                </h2>

                                <span class="small text-body-secondary">
                                    Reserva n.º {{ $reserva->id }}
                                </span>
                            </div>

                            <dl class="row mb-0">
                                <dt class="col-5 fw-normal">Habitación</dt>
                                <dd class="col-7 text-end fw-semibold">
                                    {{ $reserva->numero_habitacion }}
                                </dd>

                                <dt class="col-5 fw-normal">Entrada</dt>
                                <dd class="col-7 text-end">
                                    {{ \Carbon\Carbon::parse($reserva->check_in)->format('d/m/Y') }}
                                </dd>

                                <dt class="col-5 fw-normal">Salida</dt>
                                <dd class="col-7 text-end">
                                    {{ \Carbon\Carbon::parse($reserva->check_out)->format('d/m/Y') }}
                                </dd>

                                <dt class="col-5 fw-normal">Huéspedes</dt>
                                <dd class="col-7 text-end">
                                    {{ $reserva->guest_count }}
                                </dd>
                            </dl>

                            <div class="d-flex justify-content-between
                                align-items-center border-top pt-3 mt-2">
                                <span class="fw-semibold">Precio total</span>

                                <span class="fs-5 fw-bold">
                                    {{ number_format($reserva->total_price, 2, ',', '.') }} €
                                </span>
                            </div>
                        </section>

                        @if ($puedeConfirmar)
                        <div class="alert alert-warning small mt-4 mb-3" role="status">
                            <strong>Tu habitación está bloqueada temporalmente.</strong>

                            <p class="mb-0 mt-1">
                                Confirma tu reserva antes de las
                                <strong>
                                    {{ \Carbon\Carbon::parse($reserva->confirmation_expires_at)->timezone('Europe/Madrid')->format('H:i:s') }}
                                </strong>
                                (hora peninsular española).
                            </p>
                        </div>

                        <form method="POST" action="{{ request()->fullUrl() }}">
                            @csrf

                            <button type="submit"
                                class="btn btn-primary w-100 fw-semibold py-2">
                                Confirmar reserva
                            </button>
                        </form>

                        <p class="small text-body-secondary text-center mt-3 mb-0">
                            Si no confirmas dentro del plazo, la habitación
                            volverá a estar disponible.
                        </p>

                        @else
                        <a href="{{ route('disponibilidad') }}"
                            class="btn btn-volver w-100 mt-4">
                            Volver a la búsqueda
                        </a>
                        @endif

                    </div>
                </div>

            </div>
        </div>
    </main>

</body>

</html>