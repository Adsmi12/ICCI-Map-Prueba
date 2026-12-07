<?php

namespace App\Services\Routing;

/**
 * Grafo peatonal EXTERIOR en memoria: nodos y lista de adyacencia.
 *
 * Solo contiene arrays simples (no modelos Eloquent), de modo que se puede
 * guardar en caché y construir en pruebas sin tocar la base de datos.
 *
 * Este es el formato INTERNO del motor. GraphLoader traduce las columnas de
 * la BD (nodes.latitude, edges.distance, ...) a este formato en un solo lugar.
 *
 * Nodo:   ['id', 'codigo', 'lat', 'lng', 'etiqueta']
 * Arista: ['tramo_id', 'hacia', 'tipo', 'distancia_m', 'accesible']
 */
class Grafo
{
    /**
     * @param  array<int, array<string, mixed>>  $nodos        Indexados por id
     * @param  array<int, array<int, array<string, mixed>>>  $adyacencia  id => aristas
     */
    public function __construct(
        private array $nodos,
        private array $adyacencia,
    ) {
    }

    /**
     * Construye el grafo a partir de nodos y tramos. Cada tramo se agrega en
     * ambos sentidos. Los tramos con un nodo inexistente se ignoran.
     *
     * @param  array<int, array<string, mixed>>  $nodos   Indexados por id
     * @param  array<int, array<string, mixed>>  $tramos  ['id', 'desde_id', 'hasta_id', 'tipo', 'distancia_m', 'accesible']
     */
    public static function desdeTramos(array $nodos, array $tramos): self
    {
        $adyacencia = [];

        foreach ($tramos as $t) {
            $desde = (int) $t['desde_id'];
            $hasta = (int) $t['hasta_id'];

            if (!isset($nodos[$desde], $nodos[$hasta])) {
                continue;
            }

            $base = [
                'tramo_id' => $t['id'] ?? null,
                'tipo' => $t['tipo'],
                'distancia_m' => (float) $t['distancia_m'],
                'accesible' => (bool) $t['accesible'],
            ];

            $adyacencia[$desde][] = ['hacia' => $hasta] + $base;
            $adyacencia[$hasta][] = ['hacia' => $desde] + $base;
        }

        return new self($nodos, $adyacencia);
    }

    public static function desdeArray(array $datos): self
    {
        return new self($datos['nodos'], $datos['adyacencia']);
    }

    public function toArray(): array
    {
        return ['nodos' => $this->nodos, 'adyacencia' => $this->adyacencia];
    }

    public function tieneNodo(int $id): bool
    {
        return isset($this->nodos[$id]);
    }

    /** @return array<int, array<string, mixed>> Todos los nodos, indexados por id. */
    public function nodos(): array
    {
        return $this->nodos;
    }

    /** @return array<string, mixed> */
    public function nodo(int $id): array
    {
        return $this->nodos[$id];
    }

    /** @return array<int, array<string, mixed>> */
    public function vecinos(int $id): array
    {
        return $this->adyacencia[$id] ?? [];
    }
}
