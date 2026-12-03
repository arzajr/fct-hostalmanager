<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DisponibilidadController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/disponibilidad', [DisponibilidadController::class, 'index'])
    ->name('disponibilidad');