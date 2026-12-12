<?php

namespace App\Http\Controllers;

use App\Services\ReservationPriceCalculator;
use App\Services\ReservationService;
use App\Services\RoomAvailabilityService;
use App\Services\TurnstileService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Mail\ConfirmacionReservaMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

class ReservaController extends Controller
{
    public function create(
        Request $request,
        int $habitacionId,
        ReservationPriceCalculator $calculador,
        RoomAvailabilityService $disponibilidad,
        TurnstileService $turnstile
    ) {
        $validador = Validator::make($request->only(['entrada', 'salida']), [
            'entrada' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'salida' => ['required', 'date_format:Y-m-d', 'after:entrada'],
        ], [
            'entrada.required' => 'Indica la fecha de entrada.',
            'entrada.date_format' => 'La fecha de entrada debe tener el formato AAAA-MM-DD.',
            'entrada.after_or_equal' => 'La fecha de entrada debe ser hoy o posterior.',
            'salida.required' => 'Indica la fecha de salida.',
            'salida.date_format' => 'La fecha de salida debe tener el formato AAAA-MM-DD.',
            'salida.after' => 'La salida debe ser posterior a la entrada.',
        ]);

        if ($validador->fails()) {
            return redirect()
                ->route('disponibilidad')
                ->withErrors($validador)
                ->withInput($request->only(['entrada', 'salida']));
        }

        $fechas = $validador->validated();

        $habitacion = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.id', $habitacionId)
            ->select('rooms.id', 'rooms.number', 'rooms.room_type_id')
            ->firstOrFail();

        if (! $disponibilidad->estaDisponible($habitacionId, $fechas['entrada'], $fechas['salida'])) {
            return redirect()
                ->route('disponibilidad', $fechas)
                ->with('aviso', 'La habitación ya no está disponible para esas fechas.');
        }

        try {
            $total = $calculador->calculate(
                $habitacion->room_type_id,
                new DateTimeImmutable($fechas['entrada']),
                new DateTimeImmutable($fechas['salida'])
            );
        } catch (\DomainException $error) {
            return redirect()
                ->route('disponibilidad', $fechas)
                ->with('aviso', 'No se puede calcular el precio de esta habitación para las fechas seleccionadas.');
        }

        return view('reservas.create', [
            'habitacion' => $habitacion,
            'fechas' => $fechas,
            'total' => $total,
            'turnstileActivo' => $turnstile->estaActivo(),
        ]);
    }

    public function store(
        Request $request,
        int $habitacionId,
        ReservationService $reservas,
        TurnstileService $turnstile
    ) {
        $turnstileActivo = $turnstile->estaActivo();
        $datos = $request->validate([
            'entrada' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'salida' => ['required', 'date_format:Y-m-d', 'after:entrada'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'cf-turnstile-response' => $turnstileActivo
                ? ['required', 'string', 'max:2048']
                : ['exclude'],
        ], [
            'entrada.after_or_equal' => 'La fecha de entrada debe ser hoy o posterior.',
            'entrada.required' => 'Indica la fecha de entrada.',
            'entrada.date_format' => 'La fecha de entrada debe tener el formato AAAA-MM-DD.',
            'salida.required' => 'Indica la fecha de salida.',
            'salida.date_format' => 'La fecha de salida debe tener el formato AAAA-MM-DD.',
            'salida.after' => 'La salida debe ser posterior a la entrada.',

            'first_name.required' => 'Indica tu nombre.',
            'first_name.string' => 'El nombre debe ser un texto.',
            'first_name.max' => 'El nombre puede tener hasta 100 caracteres.',

            'last_name.required' => 'Indica tus apellidos.',
            'last_name.string' => 'Los apellidos deben ser un texto.',
            'last_name.max' => 'Los apellidos pueden tener hasta 150 caracteres.',

            'email.required' => 'Indica tu correo electrónico.',
            'email.email' => 'Introduce un correo electrónico válido.',
            'email.max' => 'El correo electrónico puede tener hasta 255 caracteres.',

            'phone.required' => 'Indica tu teléfono.',
            'phone.string' => 'El teléfono debe ser un texto.',
            'phone.max' => 'El teléfono puede tener hasta 30 caracteres.',

            'cf-turnstile-response.required' => 'Completa la verificación de seguridad.',
            'cf-turnstile-response.string' => 'La verificación de seguridad no es válida.',
            'cf-turnstile-response.max' => 'La verificación de seguridad no es válida.',
        ]);

        if ($turnstileActivo) {
            try {
                $verificado = $turnstile->verificar(
                    $datos['cf-turnstile-response']
                );
            } catch (\RuntimeException $error) {
                throw ValidationException::withMessages([
                    'cf-turnstile-response' => $error->getMessage(),
                ]);
            }

            if (! $verificado) {
                throw ValidationException::withMessages([
                    'cf-turnstile-response' => 'No se ha podido completar la verificación de seguridad. Inténtalo de nuevo.',
                ]);
            }
        }

        $habitacion = DB::table('rooms')
            ->join('establishments', 'rooms.establishment_id', '=', 'establishments.id')
            ->where('establishments.slug', 'hotel-restaurante-las-vegas')
            ->where('rooms.id', $habitacionId)
            ->select('rooms.id')
            ->firstOrFail();

        try {
            $reservaId = DB::transaction(function () use ($datos, $habitacion, $reservas) {
                $ahora = now();

                $huespedId = DB::table('guests')->insertGetId([
                    'first_name' => $datos['first_name'],
                    'last_name' => $datos['last_name'],
                    'email' => $datos['email'],
                    'phone' => $datos['phone'],
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);

                return $reservas->crear(
                    $huespedId,
                    $habitacion->id,
                    $datos['entrada'],
                    $datos['salida']
                );
            });
        } catch (\DomainException $error) {
            return redirect()
                ->route('disponibilidad', [
                    'entrada' => $datos['entrada'],
                    'salida' => $datos['salida'],
                ])
                ->with('aviso', 'No se puede calcular el precio de esta habitación para las fechas seleccionadas.');
        } catch (\RuntimeException $error) {
            if ($error->getMessage() !== 'La habitación no está disponible para esas fechas.') {
                throw $error;
            }

            return redirect()
                ->route('disponibilidad', [
                    'entrada' => $datos['entrada'],
                    'salida' => $datos['salida'],
                ])
                ->with('aviso', 'La habitación ya no está disponible para esas fechas.');
        }

        $caducidad = DB::table('reservations')
            ->where('id', $reservaId)
            ->value('confirmation_expires_at');

        $enlaceConfirmacion = URL::temporarySignedRoute(
            'reservas.confirmacion.show',
            Carbon::parse($caducidad),
            ['reservaId' => $reservaId]
        );

        try {
            Mail::to($datos['email'])->send(
                new ConfirmacionReservaMail($reservaId, $enlaceConfirmacion)
            );
        } catch (TransportExceptionInterface $error) {
            report($error);

            if (
                $error instanceof UnexpectedResponseException
                && $error->getCode() >= 500
                && $error->getCode() < 600
            ) {
                $cancelada = $reservas->cancelarPorRechazoDeCorreo($reservaId);

                $aviso = $cancelada
                    ? 'El servidor de correo ha rechazado el envío. La solicitud se ha cancelado. Puedes volver a consultar la disponibilidad.'
                    : 'El servidor de correo ha rechazado el envío. La solicitud ya no estaba pendiente.';

                return redirect()
                    ->route('disponibilidad', [
                        'entrada' => $datos['entrada'],
                        'salida' => $datos['salida'],
                    ])
                    ->with('aviso', $aviso);
            }

            return redirect()
                ->route('disponibilidad', [
                    'entrada' => $datos['entrada'],
                    'salida' => $datos['salida'],
                ])
                ->with(
                    'aviso',
                    'No hemos podido verificar el envío del correo. '
                        . 'Tu solicitud sigue pendiente hasta que venza el plazo de 10 minutos desde su creación. '
                        . 'Si recibes el enlace, puedes usarlo dentro de ese plazo.'
                );
        }

        return redirect()
            ->route('disponibilidad')
            ->with(
                'confirmacion',
                'Hemos recibido tu solicitud de reserva. Dispones de 10 minutos para confirmarla mediante el enlace enviado a tu correo electrónico.'
            );
    }
}
