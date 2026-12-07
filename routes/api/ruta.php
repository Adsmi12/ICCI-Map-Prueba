<?php

use App\Http\Controllers\Api\RutaController;
use Illuminate\Support\Facades\Route;

// HU-05 · Obtener una ruta. Se carga desde routes/api.php (prefijo /api).
Route::post('/ruta', [RutaController::class, 'store'])->name('api.ruta');
