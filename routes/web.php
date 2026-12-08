<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AsistenteController;

Route::get('/', function () {
    return view('welcome');
});
Route::post('/asistente/consultar', [AsistenteController::class, 'consultar'])
    ->name('asistente.consultar');
