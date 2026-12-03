<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso de recepción · HostalManager</title>
</head>

<body>
    <main>
        <h1>Acceso de recepción</h1>

        @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
        @endif

        <form method="POST" action="{{ url('/login') }}">
            @csrf

            <p>
                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email"
                    autocomplete="username" value="{{ old('email') }}" required>
            </p>

            <p>
                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password"
                    autocomplete="current-password" required>
            </p>

            <button type="submit">Iniciar sesión</button>
        </form>
    </main>
</body>

</html>