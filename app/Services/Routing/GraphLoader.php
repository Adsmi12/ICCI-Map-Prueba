<?php

namespace App\Services\Routing;

use App\Models\Edge;
use App\Models\Node;
use Illuminate\Support\Facades\Cache;

/**
 * Carga el grafo peatonal exterior desde MySQL y lo mantiene en caché.
 *
 * Solo entran los nodos y tramos con `is_active = true`. La caché se invalida
 * desde App\Observers\GrafoObserver cada vez que se guarda o borra un nodo o
 * un tramo.
 *
 * Es el ÚNICO lugar que traduce las columnas de la BD al formato interno del
 * motor (ver Grafo).
 */
class GraphLoader
{
    /** Clave de caché del grafo. Contrato del equipo: no cambiar. */
    public const CACHE_KEY = 'grafo.v1';

    public function cargar(): Grafo
    {
        $datos = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->construir());

        return Grafo::desdeArray($datos);
    }

    /** Descarta el grafo cacheado; el próximo cálculo lo reconstruye. */
    public function invalidar(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Arma el grafo desde la BD. Devuelve un array (no objetos) para que sea
     * seguro de cachear.
     */
    private function construir(): array
    {
        $nodos = Node::query()
            ->where('is_active', true)
            ->get(['id', 'code', 'name', 'latitude', 'longitude'])
            ->mapWithKeys(fn (Node $n): array => [
                (int) $n->id => [
                    'id' => (int) $n->id,
                    'codigo' => $n->code,
                    'etiqueta' => $n->name,
                    'lat' => (float) $n->latitude,
                    'lng' => (float) $n->longitude,
                ],
            ])
            ->all();

        $minimos = config('campus.distancia_minima_m', []);

        $tramos = Edge::query()
            ->activos()
            ->get(['id', 'node_a_id', 'node_b_id', 'type', 'distance', 'is_accessible'])
            ->map(fn (Edge $e): array => [
                'id' => $e->id,
                'desde_id' => $e->node_a_id,
                'hasta_id' => $e->node_b_id,
                'tipo' => $e->type,
                // Una escalera no puede costar ~0 m aunque sus extremos casi coincidan.
                'distancia_m' => max((float) $e->distance, (float) ($minimos[$e->type] ?? 0)),
                'accesible' => $e->is_accessible,
            ])
            ->all();

        // Los tramos que tocan un nodo inactivo se descartan en desdeTramos().
        return Grafo::desdeTramos($nodos, $tramos)->toArray();
    }
}
