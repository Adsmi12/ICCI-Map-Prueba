<?php

namespace App\Services\Routing;

/**
 * Resultado inmutable de un cálculo de ruta.
 */
final class ResultadoRuta
{
    /**
     * @param  int[]  $nodos       IDs de nodos en orden de recorrido
     * @param  int[]  $tramosIds   IDs de los tramos recorridos (para buscar avisos)
     * @param  array<int, array{0: float, 1: float}>  $puntos  [lat, lng] en orden de recorrido
     * @param  array<int, mixed>  $avisos
     * @param  array<string, mixed>|null  $destino  Qué es el destino (edificio, sala, punto)
     */
    public function __construct(
        public readonly array $nodos,
        public readonly array $tramosIds,
        public readonly array $puntos,
        public readonly float $distanciaM,
        public readonly int $tiempoS,
        public readonly array $avisos = [],
        public readonly ?array $destino = null,
    ) {
    }

    /** Copia del resultado con los avisos del camino. */
    public function conAvisos(array $avisos): self
    {
        return new self($this->nodos, $this->tramosIds, $this->puntos, $this->distanciaM, $this->tiempoS, $avisos, $this->destino);
    }

    /** Copia del resultado con la descripción del destino. */
    public function conDestino(?array $destino): self
    {
        return new self($this->nodos, $this->tramosIds, $this->puntos, $this->distanciaM, $this->tiempoS, $this->avisos, $destino);
    }

    /** Formato del contrato de la API (campo `data` de la respuesta). */
    public function toArray(): array
    {
        return [
            'distancia_m' => round($this->distanciaM, 1),
            'tiempo_s' => $this->tiempoS,
            'puntos' => $this->puntos,
            'avisos' => $this->avisos,
            'destino' => $this->destino,
        ];
    }
}
