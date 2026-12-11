<?php

namespace Tests\Feature;

use Tests\TestCase;

class LimiteIntentosReservaTest extends TestCase
{
    public function test_el_sexto_intento_de_reserva_en_un_minuto_es_bloqueado(): void
    {
        $url = route('reservas.store', ['habitacionId' => 1]);

        for ($i = 1; $i <= 5; $i++) {
            $respuesta = $this->postJson($url, []);

            $respuesta->assertUnprocessable();
        }

        $respuesta = $this->postJson($url, []);

        $respuesta->assertTooManyRequests();
    }
}