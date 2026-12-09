<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

trait RefreshDatabaseDePruebas
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $resultado = DB::connection()->selectFromWriteConnection(
            'SELECT DATABASE() AS nombre'
        );

        $nombre = $resultado[0]->nombre;

        if ($nombre !== 'testing') {
            throw new RuntimeException(
                "RefreshDatabase detenido. La base activa es '{$nombre}' y se esperaba 'testing'."
            );
        }
    }
}