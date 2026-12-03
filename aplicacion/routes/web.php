<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\ReservaController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/disponibilidad', [DisponibilidadController::class, 'index'])
    ->name('disponibilidad');

Route::get('/habitaciones/{habitacionId}/reservar', [ReservaController::class, 'create'])
    ->whereNumber('habitacionId')
    ->name('reservas.create');

    Route::post('/habitaciones/{habitacionId}/reservar', [ReservaController::class, 'store'])
    ->whereNumber('habitacionId')
    ->name('reservas.store');