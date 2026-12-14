<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Enlace de confirmación no válido · Hotel Restaurante Las Vegas</title>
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
                    <div class="card-body p-3 p-md-4 text-center">

                        <div class="text-secondary mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                width="56" height="56"
                                fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round"
                                stroke-linejoin="round"
                                viewBox="0 0 24 24"
                                aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                        </div>

                        <span class="badge rounded-pill text-bg-secondary mb-3">
                            Enlace no válido
                        </span>

                        <h1 class="h4 fw-bold mb-3">
                            Este enlace ha caducado o no es válido
                        </h1>

                        <p class="text-body-secondary mb-4">
                            No hemos podido acceder a la confirmación
                            de tu reserva mediante este enlace.
                        </p>

                        <div class="bg-light border rounded-3 p-3 mb-4 text-start">
                            <h2 class="h6 fw-semibold mb-2">
                                ¿Qué ha podido ocurrir?
                            </h2>

                            <ul class="small text-body-secondary mb-0 ps-3">
                                <li class="mb-2">
                                    Han transcurrido más de 10 minutos
                                    desde la solicitud de reserva.
                                </li>
                                <li>
                                    El enlace está incompleto o ha sido modificado.
                                </li>
                            </ul>
                        </div>

                        <a href="{{ route('disponibilidad') }}"
                            class="btn btn-primary w-100 fw-semibold py-2">
                            Consultar disponibilidad
                        </a>

                        <p class="small text-body-secondary mt-3 mb-0">
                            Si ya confirmaste tu reserva, no necesitas
                            realizar una nueva solicitud.
                        </p>

                    </div>
                </div>

            </div>
        </div>
    </main>

</body>

</html>