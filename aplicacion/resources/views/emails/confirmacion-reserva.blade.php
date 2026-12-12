<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Solicitud de reserva n.º {{ $reservaId }}</title>
</head>

<body>
    <h1>Hotel Restaurante Las Vegas</h1>

    <p>Hemos recibido tu solicitud de reserva n.º {{ $reservaId }}.</p>

    <p>
        Dispones de 10 minutos desde que enviaste la solicitud para confirmarla.
        Abre el enlace, revisa los datos de tu estancia y pulsa «Confirmar reserva».
    </p>

    <p><a href="{{ $enlaceConfirmacion }}">Revisar mi reserva</a></p>

    <p>Si el plazo vence, tendrás que volver a consultar la disponibilidad.</p>
</body>

</html>