<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Datos para dibujar el grafo exterior y elegir destinos (página de prueba de
 * rutas y mapa de administración de tramos, HU-14). Incluye los tramos
 * inactivos con su bandera `is_active` para poder mostrarlos bloqueados.
 */
class GrafoController extends Controller
{
    public function index(): JsonResponse
    {
        $nodos = DB::table('nodes')
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'latitude', 'longitude', 'is_reference'])
            ->map(fn ($n): array => [
                'id' => (int) $n->id,
                'code' => $n->code,
                'name' => $n->name,
                'lat' => (float) $n->latitude,
                'lng' => (float) $n->longitude,
                'is_reference' => (bool) $n->is_reference,
            ]);

        $tramos = DB::table('edges')
            ->orderBy('id')
            ->get(['id', 'node_a_id', 'node_b_id', 'type', 'is_active', 'is_accessible'])
            ->map(fn ($e): array => [
                'id' => (int) $e->id,
                'a' => (int) $e->node_a_id,
                'b' => (int) $e->node_b_id,
                'type' => $e->type,
                'is_active' => (bool) $e->is_active,
                'is_accessible' => (bool) $e->is_accessible,
            ]);

        $edificios = DB::table('buildings')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'entrance_node_id'])
            ->map(fn ($b): array => [
                'id' => (int) $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'entrance_node_id' => $b->entrance_node_id !== null ? (int) $b->entrance_node_id : null,
            ]);

        $salas = DB::table('rooms')
            ->join('floors', 'floors.id', '=', 'rooms.floor_id')
            ->orderBy('rooms.name')
            ->get(['rooms.id', 'rooms.name', 'floors.building_id', 'floors.number as piso'])
            ->map(fn ($r): array => [
                'id' => (int) $r->id,
                'name' => $r->name,
                'edificio_id' => (int) $r->building_id,
                'piso' => (int) $r->piso,
            ]);

        return ApiResponse::ok(compact('nodos', 'tramos', 'edificios', 'salas'));
    }
}
