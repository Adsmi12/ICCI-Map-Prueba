<?php

namespace App\Services\Routing;

use Illuminate\Support\Facades\DB;

/**
 * Traduce un destino ("edificio 3", "sala 12") al nodo del grafo exterior
 * donde termina la ruta, y describe qué es para que la pantalla ofrezca
 * "Ver detalle del edificio".
 *
 *  building -> la entrada del edificio (buildings.entrance_node_id)
 *  room     -> la entrada del edificio que contiene la sala (el interior se
 *              ve en el plano del piso, no en la ruta)
 *  node     -> el propio nodo (y su edificio, si es la entrada de uno)
 */
class LugarResolver
{
    public const TIPOS = ['building', 'room', 'node'];

    /**
     * @return array{nodo_id: int, destino: array<string, mixed>}
     *
     * @throws RutaException  Si el destino no existe o no tiene punto de llegada.
     */
    public function resolver(string $tipo, int $id): array
    {
        $resuelto = match ($tipo) {
            'building' => $this->edificio($id),
            'room' => $this->sala($id),
            'node' => $this->nodo($id),
            default => null,
        };

        if ($resuelto === null) {
            throw RutaException::destinoInvalido();
        }

        return $resuelto;
    }

    private function edificio(int $id): ?array
    {
        $e = DB::table('buildings')->where('id', $id)->first(['id', 'name', 'entrance_node_id']);

        if ($e === null || $e->entrance_node_id === null) {
            return null;
        }

        return $this->armar((int) $e->entrance_node_id, 'building', (int) $e->id, $e->name, $e, null);
    }

    private function sala(int $id): ?array
    {
        $s = DB::table('rooms')
            ->join('floors', 'floors.id', '=', 'rooms.floor_id')
            ->join('buildings', 'buildings.id', '=', 'floors.building_id')
            ->where('rooms.id', $id)
            ->first([
                'rooms.id as sala_id', 'rooms.name as sala', 'floors.number as piso',
                'buildings.id', 'buildings.name', 'buildings.entrance_node_id',
            ]);

        if ($s === null || $s->entrance_node_id === null) {
            return null;
        }

        $sala = ['id' => (int) $s->sala_id, 'nombre' => $s->sala, 'piso' => (int) $s->piso];

        return $this->armar((int) $s->entrance_node_id, 'room', (int) $s->sala_id, $s->sala, $s, $sala);
    }

    private function nodo(int $id): ?array
    {
        $n = DB::table('nodes')->where('id', $id)->first(['id', 'name']);

        if ($n === null) {
            return null;
        }

        $edificio = DB::table('buildings')->where('entrance_node_id', $id)->first(['id', 'name']);

        return $this->armar((int) $n->id, 'node', (int) $n->id, $n->name, $edificio, null);
    }

    /** @param  object|null  $edificio  Con propiedades id y name */
    private function armar(int $nodoId, string $tipo, int $id, string $nombre, ?object $edificio, ?array $sala): array
    {
        return [
            'nodo_id' => $nodoId,
            'destino' => [
                'tipo' => $tipo,
                'id' => $id,
                'nombre' => $nombre,
                'edificio' => $edificio !== null ? ['id' => (int) $edificio->id, 'nombre' => $edificio->name] : null,
                'sala' => $sala,
            ],
        ];
    }
}
