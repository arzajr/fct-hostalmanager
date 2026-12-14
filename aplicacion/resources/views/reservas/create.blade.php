<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservar habitación {{ $habitacion->number }} · Hotel Restaurante Las Vegas</title>
    @vite('resources/css/hostalmanager.css')
    @if ($turnstileActivo)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>

<body class="bg-light">
    <header class="bg-white border-bottom px-3 py-2 text-center">
        <span class="fw-semibold">Hotel Restaurante Las Vegas</span>
    </header>

    <main class="container-md px-3 py-4">
        <div class="col-lg-8 mx-auto">
            <h1 class="h4 mb-3">Tus datos</h1>

            @if ($errors->hasAny(['entrada', 'salida', 'huespedes']))
            <div class="alert alert-danger" role="alert">
                <p class="mb-1">Revisa los datos de la estancia.</p>
                <ul class="list-unstyled mb-2">
                    @error('entrada')
                    <li>{{ $message }}</li>
                    @enderror

                    @error('salida')
                    <li>{{ $message }}</li>
                    @enderror

                    @error('huespedes')
                    <li>{{ $message }}</li>
                    @enderror
                </ul>
                <a class="alert-link" href="{{ route('disponibilidad', $fechas) }}">
                    Corregir los datos en la búsqueda
                </a>
            </div>
            @endif

            <form method="POST" action="{{ route('reservas.store', ['habitacionId' => $habitacion->id]) }}">
                @csrf
                <input type="hidden" name="entrada" value="{{ $fechas['entrada'] }}">
                <input type="hidden" name="salida" value="{{ $fechas['salida'] }}">
                <input type="hidden" name="huespedes" value="{{ $numeroHuespedes }}">
                <fieldset>
                    <legend class="visually-hidden">Datos del huésped</legend>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="first_name">Nombre</label>
                            <input type="text" id="first_name" name="first_name"
                                class="form-control @error('first_name') is-invalid @enderror"
                                value="{{ old('first_name') }}" maxlength="100" autocomplete="given-name" required
                                @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>
                            @error('first_name')
                            <div class="invalid-feedback" id="first_name-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="last_name">Apellidos</label>
                            <input type="text" id="last_name" name="last_name"
                                class="form-control @error('last_name') is-invalid @enderror"
                                value="{{ old('last_name') }}" maxlength="150" autocomplete="family-name" required
                                @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>
                            @error('last_name')
                            <div class="invalid-feedback" id="last_name-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="email">Correo electrónico</label>
                            <input type="email" id="email" name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email') }}" maxlength="255" autocomplete="email" required
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            @error('email')
                            <div class="invalid-feedback" id="email-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="phone">Teléfono</label>
                            <input type="tel" id="phone" name="phone"
                                class="form-control @error('phone') is-invalid @enderror"
                                value="{{ old('phone') }}" maxlength="30" autocomplete="tel" required
                                @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            @error('phone')
                            <div class="invalid-feedback" id="phone-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <section class="card mt-4" aria-labelledby="resumen-estancia">
                    <div class="card-body">
                        <h2 class="h5 mb-3" id="resumen-estancia">Resumen de tu estancia</h2>
                        <p class="fw-semibold">Habitación {{ $habitacion->number }}</p>
                        <dl class="row mb-0">

                            <dt class="col-5">Huéspedes</dt>
                            <dd class="col-7 text-end">
                                {{ $numeroHuespedes }}
                            </dd>

                            <dt class="col-5">Entrada</dt>
                            <dd class="col-7 text-end">
                                {{ \Carbon\Carbon::parse($fechas['entrada'])->format('d/m/Y') }}
                            </dd>

                            <dt class="col-5">Salida</dt>
                            <dd class="col-7 text-end">
                                {{ \Carbon\Carbon::parse($fechas['salida'])->format('d/m/Y') }}
                            </dd>
                            <dt class="col-5 mb-0">Precio total</dt>
                            <dd class="col-7 text-end fw-bold mb-0">{{ number_format($total, 2, ',', '.') }} €</dd>
                        </dl>
                    </div>
                </section>

                @if ($turnstileActivo)
                <div class="mt-3">
                    <div class="cf-turnstile"
                        data-sitekey="{{ config('services.turnstile.site_key') }}"
                        data-theme="light"
                        data-size="flexible"
                        data-language="es">
                    </div>

                    @error('cf-turnstile-response')
                    <div class="text-danger mt-2" role="alert">
                        {{ $message }}
                    </div>
                    @enderror
                </div>
                @endif

                <button type="submit" class="btn btn-primary w-100 mt-3">Confirmar reserva</button>
            </form>

            <a class="btn btn-volver w-100 mt-2" href="{{ route('disponibilidad', $fechas) }}">
                Volver a la búsqueda
            </a>
        </div>
    </main>
</body>

</html>