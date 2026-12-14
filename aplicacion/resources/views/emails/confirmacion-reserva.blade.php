<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitud de reserva n.º {{ $reservaId }}</title>
</head>

<body style="margin: 0; padding: 0; background-color: #F8F9FA;
    font-family: 'Instrument Sans', Arial, sans-serif; color: #212529;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
        style="background-color: #F8F9FA;">
        <tr>
            <td align="center" style="padding: 24px 12px;">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width: 560px; background-color: #FFFFFF;
                    border: 1px solid #DEE2E6; border-radius: 12px;">

                    <!-- Cabecera -->
                    <tr>
                        <td align="center"
                            style="padding: 20px; border-bottom: 1px solid #DEE2E6;">
                            <p style="margin: 0; font-size: 18px; font-weight: bold;
                                color: #1E3A5F;">
                                Hotel Restaurante Las Vegas
                            </p>
                        </td>
                    </tr>

                    <!-- Contenido principal -->
                    <tr>
                        <td style="padding: 24px;">

                            <h1 style="margin: 0 0 12px; font-size: 23px;
                                line-height: 1.3; color: #1E3A5F;">
                                Confirma tu reserva
                            </h1>

                            <p style="margin: 0 0 20px; font-size: 16px;
                                line-height: 1.6;">
                                Hemos recibido tu solicitud de reserva
                                <strong>n.º {{ $reservaId }}</strong>.
                                Revisa los datos de tu estancia antes de confirmarla.
                            </p>

                            <!-- Resumen de la estancia -->
                            <table width="100%" cellpadding="0" cellspacing="0"
                                style="background-color: #F8F9FA;
                                border: 1px solid #DEE2E6; border-radius: 8px;
                                font-size: 15px;">

                                <tr>
                                    <th colspan="2" align="left"
                                        style="padding: 16px; font-size: 17px;
                                        color: #1E3A5F;">
                                        Resumen de tu estancia
                                    </th>
                                </tr>

                                <tr>
                                    <th scope="row" align="left"
                                        style="padding: 8px 16px; font-weight: normal;">
                                        Habitación
                                    </th>
                                    <td align="right" style="padding: 8px 16px;">
                                        {{ $reserva->numero_habitacion }}
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row" align="left"
                                        style="padding: 8px 16px; font-weight: normal;">
                                        Entrada
                                    </th>
                                    <td align="right" style="padding: 8px 16px;">
                                        {{ \Carbon\Carbon::parse($reserva->check_in)->format('d/m/Y') }}
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row" align="left"
                                        style="padding: 8px 16px; font-weight: normal;">
                                        Salida
                                    </th>
                                    <td align="right" style="padding: 8px 16px;">
                                        {{ \Carbon\Carbon::parse($reserva->check_out)->format('d/m/Y') }}
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row" align="left"
                                        style="padding: 8px 16px 16px; font-weight: normal;">
                                        Huéspedes
                                    </th>
                                    <td align="right" style="padding: 8px 16px 16px;">
                                        {{ $reserva->guest_count }}
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row" align="left"
                                        style="padding: 16px; border-top: 1px solid #DEE2E6;
                                        color: #1E3A5F; font-size: 16px;">
                                        Precio total
                                    </th>
                                    <td align="right"
                                        style="padding: 16px; border-top: 1px solid #DEE2E6;
                                        font-weight: bold; color: #1E3A5F; font-size: 18px;">
                                        {{ number_format($reserva->total_price, 2, ',', '.') }} €
                                    </td>
                                </tr>

                            </table>

                            <!-- Plazo de confirmación -->
                            <p style="margin: 24px 0 16px; font-size: 15px;
                                line-height: 1.6;">
                                Dispones de <strong>10 minutos</strong> desde que
                                enviaste la solicitud para confirmar tu reserva.
                            </p>

                            <p style="margin: 0 0 20px; font-size: 15px;
                                line-height: 1.6;">
                                Accede al siguiente enlace, revisa los datos
                                y pulsa «Confirmar reserva».
                            </p>

                            <!-- Botón principal -->
                            <table role="presentation" width="100%"
                                cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#1E3A5F"
                                        style="border-radius: 6px;">
                                        <a href="{{ $enlaceConfirmacion }}"
                                            style="display: block; padding: 14px 20px;
                                            color: #FFFFFF; text-decoration: none;
                                            font-size: 16px; font-weight: bold;">
                                            Confirmar mi reserva
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 20px 0 0; font-size: 14px;
                                line-height: 1.5; color: #495057;">
                                Si el plazo vence, la habitación quedará liberada
                                y tendrás que volver a consultar la disponibilidad.
                            </p>

                        </td>
                    </tr>

                    <!-- Pie de correo -->
                    <tr>
                        <td align="center"
                            style="padding: 20px; border-top: 1px solid #DEE2E6;">
                            <p style="margin: 0 0 6px; font-size: 14px;
                                font-weight: bold; color: #1E3A5F;">
                                Hotel Restaurante Las Vegas
                            </p>

                            <p style="margin: 0; font-size: 13px;
                                line-height: 1.5; color: #495057;">
                                Si no has solicitado esta reserva,
                                puedes ignorar este correo.
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>