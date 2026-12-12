<?php

use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Panel\ReservaController as PanelReservaController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\Panel\HabitacionController;
use App\Http\Controllers\ConfirmacionReservaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('disponibilidad');
});

Route::get('/disponibilidad', [DisponibilidadController::class, 'index'])
    ->name('disponibilidad');

Route::get('/habitaciones/{habitacionId}/reservar', [ReservaController::class, 'create'])
    ->whereNumber('habitacionId')
    ->name('reservas.create');

Route::post('/habitaciones/{habitacionId}/reservar', [ReservaController::class, 'store'])
    ->middleware('throttle:5,1,reservas')
    ->whereNumber('habitacionId')
    ->name('reservas.store');

Route::get('/reservas/{reservaId}/confirmar', [ConfirmacionReservaController::class, 'show'])
    ->middleware('signed')
    ->whereNumber('reservaId')
    ->name('reservas.confirmacion.show');

Route::post('/reservas/{reservaId}/confirmar', [ConfirmacionReservaController::class, 'confirmar'])
    ->middleware('signed')
    ->whereNumber('reservaId')
    ->name('reservas.confirmacion.confirmar');

Route::get('/login', [LoginController::class, 'create'])->name('login');

Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/panel/reservas', [PanelReservaController::class, 'index'])
    ->middleware('auth')
    ->name('panel.reservas.index');

Route::patch('/panel/reservas/{reservaId}/cancelar', [PanelReservaController::class, 'cancelar'])
    ->middleware('auth')
    ->whereNumber('reservaId')
    ->name('panel.reservas.cancelar');

Route::get('/panel/habitaciones', [HabitacionController::class, 'index'])
    ->middleware('auth')
    ->name('panel.habitaciones.index');

Route::patch('/panel/habitaciones/{habitacionId}/estado', [HabitacionController::class, 'actualizarEstado'])
    ->middleware('auth')
    ->whereNumber('habitacionId')
    ->name('panel.habitaciones.actualizarEstado');
