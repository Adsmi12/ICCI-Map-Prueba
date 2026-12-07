<?php

use Illuminate\Support\Facades\Route;

/*
| Página de prueba de rutas y ubicación (HU-05, HU-04, HU-09).
| Funciona sin el mapa de HU-01 y sirve para las pruebas E2E.
| Solo en entorno local o de pruebas. Se carga desde routes/web.php con:
|
|   if (app()->environment(['local', 'testing'])) {
|       require __DIR__ . '/pruebas.php';
|   }
*/

Route::view('/pruebas/ruta', 'pruebas.ruta')->name('pruebas.ruta');
