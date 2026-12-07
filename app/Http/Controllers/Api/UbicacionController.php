<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UbicacionRequest;
use App\Services\Ubicacion\NodoLocator;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * HU-04 · Definir mi ubicación de origen.
 */
class UbicacionController extends Controller
{
    /** Convierte lat/lng del GPS en el nodo del grafo desde donde parte la ruta. */
    public function resolver(UbicacionRequest $request, NodoLocator $locator): JsonResponse
    {
        $resuelta = $locator->resolver(
            (float) $request->input('lat'),
            (float) $request->input('lng'),
            $request->filled('precision') ? (float) $request->input('precision') : null,
        );

        return ApiResponse::ok($resuelta->toArray());
    }

    /**
     * Lugares que se pueden elegir como origen manual ("Estoy en..."): los
     * nodos marcados como referencia (entradas de edificios e hitos). Filtro opcional ?q= por nombre.
     */
    public function origenes(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $lugares = DB::table('nodes')
            ->leftJoin('buildings', 'buildings.entrance_node_id', '=', 'nodes.id')
            ->where('nodes.is_active', true)
            ->where('nodes.is_reference', true)
            ->when($q !== '', fn ($c) => $c->where('nodes.name', 'like', '%' . addcslashes($q, '%_\\') . '%'))
            ->orderBy('nodes.name')
            ->limit(50)
            ->get(['nodes.id', 'nodes.code', 'nodes.name', 'buildings.name as edificio'])
            ->map(fn ($l): array => [
                'id' => (int) $l->id,
                'code' => $l->code,
                'name' => $l->name,
                'edificio' => $l->edificio,
            ]);

        return ApiResponse::ok($lugares);
    }
}
