<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class TurnstileService
{
    public function estaActivo(): bool
    {
        if (app()->environment('local', 'testing')) {
            return config('services.turnstile.enabled') !== false;
        }

        return true;
    }

    public function verificar(string $token): bool
    {
        try {
            $respuesta = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                ]);
        } catch (ConnectionException $error) {
            throw new \RuntimeException(
                'No se ha podido contactar con el servicio de verificación. Inténtalo de nuevo.',
                0,
                $error
            );
        }

        if (! $respuesta->successful()) {
            throw new \RuntimeException(
                'El servicio de verificación no está disponible. Inténtalo de nuevo.'
            );
        }

        return $respuesta->json('success') === true;
    }
}
