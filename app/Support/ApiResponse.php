<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Formato único de respuesta de la API: {ok, data, error}.
 * Si otro integrante ya creó este helper, conservar el que se mergeó primero.
 */
class ApiResponse
{
    public static function ok(mixed $data = null, int $estado = 200): JsonResponse
    {
        return response()->json(
            ['ok' => true, 'data' => $data, 'error' => null],
            $estado,
            [],
            JSON_UNESCAPED_UNICODE
        );
    }

    public static function error(string $codigo, string $mensaje, int $estado = 400, mixed $detalle = null): JsonResponse
    {
        return response()->json(
            ['ok' => false, 'data' => null, 'error' => [
                'codigo' => $codigo,
                'mensaje' => $mensaje,
                'detalle' => $detalle,
            ]],
            $estado,
            [],
            JSON_UNESCAPED_UNICODE
        );
    }
}
