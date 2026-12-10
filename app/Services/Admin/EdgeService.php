<?php

namespace App\Services\Admin;

use App\Models\Edge;
use App\Models\Node;
use Illuminate\Database\Eloquent\Collection;

class EdgeService
{
    /**
     * @return array{
     *     edges: Collection<int, Edge>,
     *     nodesById: Collection<int, Node>,
     *     mapData: array{
     *         nodos: list<array{id: int, code: string, name: string, lat: float, lng: float, is_active: bool}>,
     *         tramos: list<array{id: int, node_a_id: int, node_b_id: int, type: string, is_active: bool}>
     *     }
     * }
     */
    public function datosAdministracion(): array
    {
        $nodes = Node::query()
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'latitude', 'longitude', 'is_active']);
        $edges = Edge::query()
            ->orderBy('id')
            ->get(['id', 'node_a_id', 'node_b_id', 'type', 'is_active']);

        return [
            'edges' => $edges,
            'nodesById' => $nodes->keyBy('id'),
            'mapData' => [
                'nodos' => $nodes->map(fn (Node $node): array => [
                    'id' => (int) $node->id,
                    'code' => $node->code,
                    'name' => $node->name,
                    'lat' => (float) $node->latitude,
                    'lng' => (float) $node->longitude,
                    'is_active' => (bool) $node->is_active,
                ])->values()->all(),
                'tramos' => $edges->map(fn (Edge $edge): array => [
                    'id' => (int) $edge->id,
                    'node_a_id' => (int) $edge->node_a_id,
                    'node_b_id' => (int) $edge->node_b_id,
                    'type' => $edge->type,
                    'is_active' => (bool) $edge->is_active,
                ])->values()->all(),
            ],
        ];
    }

    public function setActive(Edge $edge, bool $isActive): void
    {
        $edge->update(['is_active' => $isActive]);
    }
}
