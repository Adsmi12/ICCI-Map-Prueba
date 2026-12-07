<?php

namespace App\Services\Routing;

use SplPriorityQueue;

/**
 * Motor de rutas: Dijkstra sobre el grafo peatonal exterior. Las rutas
 * terminan en un nodo (la entrada de un edificio u otro punto); el interior
 * de los edificios no forma parte del grafo.
 *
 * costo de un tramo = distancia_m × factor del tipo (config/campus.php).
 * El tiempo y la distancia que se informan usan la distancia real, no el costo.
 */
class RouteService
{
    public function __construct(private GraphLoader $loader)
    {
    }

    /**
     * Calcula la ruta entre dos nodos usando el grafo actual (con caché).
     *
     * @throws RutaException
     */
    public function calcular(int $origenId, int $destinoId, bool $evitarEscaleras = false): ResultadoRuta
    {
        return $this->calcularEnGrafo($this->loader->cargar(), $origenId, $destinoId, $evitarEscaleras);
    }

    /**
     * Calcula la ruta sobre un grafo dado. Es pública para poder probarla
     * sin base de datos.
     *
     * @throws RutaException
     */
    public function calcularEnGrafo(
        Grafo $grafo,
        int $origenId,
        int $destinoId,
        bool $evitarEscaleras = false
    ): ResultadoRuta {
        if (!$grafo->tieneNodo($origenId) || !$grafo->tieneNodo($destinoId)) {
            throw RutaException::nodoInexistente();
        }

        if ($origenId === $destinoId) {
            throw RutaException::yaEstaAqui();
        }

        $previo = $this->dijkstra($grafo, $origenId, $destinoId, $evitarEscaleras);

        if (!isset($previo[$destinoId])) {
            throw RutaException::sinRuta();
        }

        return $this->construirResultado($grafo, $origenId, $destinoId, $previo);
    }

    /**
     * Dijkstra con cola de prioridad. Devuelve, por cada nodo alcanzado,
     * de dónde se llegó a él y por qué arista.
     *
     * @return array<int, array{desde: int, arista: array<string, mixed>}>
     */
    private function dijkstra(Grafo $grafo, int $origenId, int $destinoId, bool $evitarEscaleras): array
    {
        $factores = config('campus.factores_tipo', []);

        $costo = [$origenId => 0.0];
        $previo = [];
        $visitado = [];

        $cola = new SplPriorityQueue();
        $cola->setExtractFlags(SplPriorityQueue::EXTR_DATA);
        // SplPriorityQueue extrae la MAYOR prioridad: se usa el costo negativo.
        $cola->insert($origenId, 0.0);

        while (!$cola->isEmpty()) {
            $actual = $cola->extract();

            if (isset($visitado[$actual])) {
                continue; // entrada vieja de la cola
            }
            $visitado[$actual] = true;

            if ($actual === $destinoId) {
                break;
            }

            foreach ($grafo->vecinos($actual) as $arista) {
                if ($evitarEscaleras && $this->esNoAccesible($arista)) {
                    continue;
                }

                $hacia = $arista['hacia'];
                if (isset($visitado[$hacia])) {
                    continue;
                }

                $factor = $factores[$arista['tipo']] ?? 1.0;
                $nuevo = $costo[$actual] + $arista['distancia_m'] * $factor;

                if (!isset($costo[$hacia]) || $nuevo < $costo[$hacia]) {
                    $costo[$hacia] = $nuevo;
                    $previo[$hacia] = ['desde' => $actual, 'arista' => $arista];
                    $cola->insert($hacia, -$nuevo);
                }
            }
        }

        return $previo;
    }

    private function esNoAccesible(array $arista): bool
    {
        return $arista['tipo'] === 'escalera' || !$arista['accesible'];
    }

    /**
     * Reconstruye el camino desde el destino y calcula distancia y tiempo.
     */
    private function construirResultado(Grafo $grafo, int $origenId, int $destinoId, array $previo): ResultadoRuta
    {
        $nodos = [$destinoId];
        $aristas = [];
        $actual = $destinoId;

        while ($actual !== $origenId) {
            $paso = $previo[$actual];
            array_unshift($aristas, $paso['arista']);
            $actual = $paso['desde'];
            array_unshift($nodos, $actual);
        }

        // Puntos [lat, lng] en orden de recorrido, listos para una polilínea de Leaflet.
        $puntos = array_map(static function (int $id) use ($grafo): array {
            $nodo = $grafo->nodo($id);

            return [(float) $nodo['lat'], (float) $nodo['lng']];
        }, $nodos);

        // Totales con la distancia real (no el costo ponderado).
        $distancia = array_sum(array_column($aristas, 'distancia_m'));
        $velocidad = (float) config('campus.velocidad_caminata_ms', 1.3);

        return new ResultadoRuta(
            nodos: $nodos,
            tramosIds: array_values(array_filter(array_column($aristas, 'tramo_id'))),
            puntos: $puntos,
            distanciaM: (float) $distancia,
            tiempoS: (int) ceil($distancia / $velocidad),
        );
    }
}
