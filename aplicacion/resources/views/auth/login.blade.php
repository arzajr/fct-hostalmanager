<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso de recepción · HostalManager</title>
    @vite('resources/css/hostalmanager.css')
</head>

<body class="bg-light">
    <header class="bg-white border-bottom px-3 py-2 text-center">
        <span class="fw-semibold">HostalManager</span>
    </header>

    <main class="container px-3 py-4 py-md-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">
                <div class="card">
                    <div class="card-body p-3 p-sm-4">
                        <h1 class="h4 mb-4">Acceso de recepción</h1>

                        @if ($errors->any())
                            <ul class="alert alert-danger list-unstyled" role="alert">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <form method="POST" action="{{ url('/login') }}" class="d-grid gap-3">
                            @csrf

                            <div>
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    class="form-control"
                                    autocomplete="username"
                                    value="{{ old('email') }}"
                                    required
                                >
                            </div>

                            <div>
                                <label for="password" class="form-label">Contraseña</label>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    class="form-control"
                                    autocomplete="current-password"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Iniciar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>