<?php

namespace App\Http\Controllers;

use App\Services\AsistenteCampusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AsistenteController extends Controller
{
    public function consultar(Request $request, AsistenteCampusService $asistente): JsonResponse
    {
        $datos = $request->validate([
            'mensaje' => ['required', 'string', 'max:300'],
            'ubicacion' => ['nullable', 'array'],
        ]);

        $respuesta = $asistente->procesarConsulta(
            $datos['mensaje'],
            $datos['ubicacion'] ?? null
        );

        return response()->json($respuesta);
    }
}