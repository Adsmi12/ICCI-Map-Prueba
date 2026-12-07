<?php

use App\Http\Controllers\Api\UbicacionController;
use Illuminate\Support\Facades\Route;

// HU-04 · Definir mi ubicación de origen. Se carga desde routes/api.php (prefijo /api).
Route::post('/ubicacion/resolver', [UbicacionController::class, 'resolver'])
    ->name('api.ubicacion.resolver');

Route::get('/origenes', [UbicacionController::class, 'origenes'])->name('api.origenes');
