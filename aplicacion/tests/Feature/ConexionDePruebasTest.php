<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConexionDePruebasTest extends TestCase
{
    public function test_usa_la_base_de_datos_testing(): void
    {
        $resultado = DB::selectOne('SELECT DATABASE() AS nombre');

        $this->assertSame('testing', $resultado->nombre);
    }
}
