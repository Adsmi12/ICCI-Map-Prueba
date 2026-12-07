<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RutaRequest;
use App\Services\Routing\LugarResolver;
use App\Services\Routing\RouteService;
use App\Services\Routing\RutaAvisos;
use App\Services\Routing\RutaException;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * HU-05 · Obtener una ruta. Controlador delgado: valida (RutaRequest),
 * delega en los servicios y da formato a la respuesta.
 */
class RutaController extends Controller
{
    public function store(
        RutaRequest $request,
        RouteService $rutas,
        LugarResolver $lugares,
        RutaAvisos $avisos
    ): JsonResponse {
        try {
            $lugar = $lugares->resolver(
                $request->input('destino.tipo'),
                (int) $request->input('destino.id')
            );

            $resultado = $rutas->calcular(
                (int) $request->input('origen.nodo_id'),
                $lugar['nodo_id'],
                $request->boolean('evitar_escaleras')
            );

            $resultado = $resultado->conAvisos($avisos->para($resultado))->conDestino($lugar['destino']);

            return ApiResponse::ok($resultado->toArray());
        } catch (RutaException $e) {
            return ApiResponse::error($e->codigo(), $e->getMessage(), $e->estadoHttp());
        }
    }
}
