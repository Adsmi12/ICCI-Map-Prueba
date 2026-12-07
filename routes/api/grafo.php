<?php

use App\Http\Controllers\Api\GrafoController;
use Illuminate\Support\Facades\Route;

// Geometría del grafo (página de prueba de rutas y mapa de tramos de HU-14).
Route::get('/grafo', [GrafoController::class, 'index'])->name('api.grafo');
