<?php

namespace App\Services\Ubicacion;

use App\Services\Routing\Grafo;
use App\Services\Routing\GraphLoader;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;

/**
 * Convierte una lectura de GPS en el nodo del grafo exterior desde donde parte
 * la ruta.
 *
 * Reglas (HU-04):
 *  - precisión peor que `precision_descartar_m`  -> la lectura se descarta.
 *  - punto dentro del polígono de un edificio    -> el origen es la ENTRADA de
 *    ese edificio (el GPS no es confiable adentro y el interior no es un grafo).
 *  - nodo más cercano a más de `radio_campus_m`  -> fuera del campus, sin nodo.
 *  - precisión peor que `precision_confirmar_m`  -> se avisa que puede no ser exacto.
 */
class NodoLocator
{
    public function __construct(private GraphLoader $loader)
    {
    }

    public function resolver(float $lat, float $lng, ?float $precision = null): UbicacionResuelta
    {
        $edificios = DB::table('buildings')
            ->whereNotNull('polygon')
            ->whereNotNull('entrance_node_id')
            ->get(['id', 'name', 'polygon', 'entrance_node_id'])
            ->map(fn ($b): array => [
                'id' => (int) $b->id,
                'name' => $b->name,
                'polygon' => (is_string($b->polygon) ? json_decode($b->polygon, true) : $b->polygon) ?: [],
                'entrance_node_id' => (int) $b->entrance_node_id,
            ])
            ->all();

        return $this->resolverEn($this->loader->cargar(), $edificios, $lat, $lng, $precision);
    }

    /**
     * Lógica pura (sin BD) para poder probarla en memoria.
     *
     * @param  array<int, array{id: int, name: string, polygon: array, entrance_node_id: ?int}>  $edificios
     */
    public function resolverEn(
        Grafo $grafo,
        array $edificios,
        float $lat,
        float $lng,
        ?float $precision = null
    ): UbicacionResuelta {
        $cfg = config('campus.ubicacion');

        if ($precision !== null && $precision > $cfg['precision_descartar_m']) {
            return UbicacionResuelta::descartada();
        }

        $edificio = $this->edificioQueContiene($edificios, $lat, $lng);

        if ($edificio !== null && $edificio['entrance_node_id'] !== null
            && $grafo->tieneNodo($edificio['entrance_node_id'])) {
            $nodoId = $edificio['entrance_node_id'];
        } else {
            $edificio = null; // sin entrada en el grafo no se puede anclar: se trata como exterior
            $nodoId = $this->masCercano($grafo, $lat, $lng);
        }

        if ($nodoId === null) {
            return new UbicacionResuelta(null, null, true, false, null, false, UbicacionResuelta::FUERA_DEL_CAMPUS);
        }

        $nodo = $grafo->nodo($nodoId);
        $distancia = Geo::haversine($lat, $lng, $nodo['lat'], $nodo['lng']);
        $dentro = $edificio !== null;

        // Estar dentro del polígono de un edificio implica estar en el campus.
        if (!$dentro && $distancia > $cfg['radio_campus_m']) {
            return new UbicacionResuelta(null, $distancia, true, false, null, false, UbicacionResuelta::FUERA_DEL_CAMPUS);
        }

        $precisionBaja = $precision !== null && $precision > $cfg['precision_confirmar_m'];

        return new UbicacionResuelta(
            nodo: [
                'id' => $nodo['id'],
                'codigo' => $nodo['codigo'],
                'nombre' => $nodo['etiqueta'],
            ],
            distanciaM: $distancia,
            fueraCampus: false,
            requiereConfirmacion: $precisionBaja,
            edificio: $dentro ? ['id' => $edificio['id'], 'nombre' => $edificio['name']] : null,
            descartada: false,
            motivo: $dentro ? UbicacionResuelta::DENTRO_DE_EDIFICIO
                : ($precisionBaja ? UbicacionResuelta::PRECISION_BAJA : null),
        );
    }

    /** @return array{id: int, name: string, polygon: array, entrance_node_id: ?int}|null */
    private function edificioQueContiene(array $edificios, float $lat, float $lng): ?array
    {
        foreach ($edificios as $edificio) {
            if ($edificio['polygon'] !== [] && Geo::puntoEnPoligono($lat, $lng, $edificio['polygon'])) {
                return $edificio;
            }
        }

        return null;
    }

    /** Id del nodo más cercano, o null si el grafo está vacío. */
    private function masCercano(Grafo $grafo, float $lat, float $lng): ?int
    {
        $mejor = null;
        $menor = INF;

        foreach ($grafo->nodos() as $nodo) {
            $d = Geo::haversine($lat, $lng, $nodo['lat'], $nodo['lng']);
            if ($d < $menor) {
                $menor = $d;
                $mejor = (int) $nodo['id'];
            }
        }

        return $mejor;
    }
}
