<?php

/*
|--------------------------------------------------------------------------
| Configuración del dominio del campus
|--------------------------------------------------------------------------
| Todos los valores "mágicos" del motor de rutas y de la ubicación viven
| aquí. Nada de números sueltos en el código.
*/

return [

    // Modo demostración (simulador de ubicación, HU-17 opcional).
    'demo_mode' => env('APP_DEMO_MODE', false),

    // Caja del campus para validar polígonos pegados en el admin: atrapa las
    // coordenadas con lat y lng invertidas. null = no validar. Ejemplo:
    //   ['lat' => [-18.60, -18.40], 'lng' => [-70.40, -70.20]]
    'limites' => null,

    // Velocidad de caminata para estimar el tiempo de una ruta (m/s).
    'velocidad_caminata_ms' => 1.3,

    // Multiplicador de costo según el tipo de tramo del grafo EXTERIOR.
    // costo = distancia_m × factor. Mayor factor = el algoritmo lo evita más.
    'factores_tipo' => [
        'vereda' => 1.0,
        'pasillo' => 1.0,
        'rampa' => 1.0,
        'escalera' => 1.5,
    ],

    // Distancia mínima (m) de una escalera exterior. Sus dos extremos suelen
    // compartir casi las mismas coordenadas y Haversine daría ~0 m, lo que
    // volvería "gratis" subirla.
    'distancia_minima_m' => [
        'escalera' => 6.0,
    ],

    // Umbrales de ubicación (HU-04).
    'ubicacion' => [
        'radio_campus_m' => 150,        // más lejos = "fuera del campus"
        'precision_confirmar_m' => 30,  // peor precisión = pedir confirmación
        'precision_descartar_m' => 50,  // peor precisión = descartar lectura
    ],

];
