<?php

namespace App\Services\Campus;

use App\Models\Edge;
use App\Models\Node;
use App\Support\Geo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Importa el grafo peatonal EXTERIOR: nodos (GeoJSON) y tramos (CSV), de forma
 * repetible: ejecutarlo varias veces no duplica datos.
 *
 * Formato de nodos (GeoJSON, FeatureCollection de puntos). Recordar que
 * GeoJSON guarda [lng, lat]:
 *   { "type": "Feature",
 *     "properties": { "code": "N04", "name": "Puerta principal DICI",
 *                     "reference": true, "type": "puerta", "entrance_of": "DICI" },
 *     "geometry": { "type": "Point", "coordinates": [-70.2986, -18.48925] } }
 *   `entrance_of` es opcional: el código del edificio cuya entrada es este nodo.
 *   Cualquier otra propiedad se ignora.
 *
 * Formato de tramos (CSV con encabezado):
 *   desde,hasta,tipo,accesible
 *   N01,N02,vereda,1
 *
 * La distancia de cada tramo se calcula con Haversine.
 */
class CampusImporter
{
    /**
     * Lee y valida el GeoJSON de nodos.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws InvalidArgumentException Con todos los errores encontrados.
     */
    public function leerNodos(string $json): array
    {
        $datos = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException('El GeoJSON de nodos no es válido: '.json_last_error_msg().'.');
        }
        if (! is_array($datos) || ($datos['type'] ?? null) !== 'FeatureCollection'
            || ! isset($datos['features']) || ! is_array($datos['features'])) {
            throw new InvalidArgumentException('El GeoJSON de nodos no es válido: se espera un FeatureCollection con "features".');
        }

        $nodos = [];
        $codigos = [];
        $errores = [];

        foreach ($datos['features'] as $i => $feature) {
            $n = $i + 1;
            if (! is_array($feature)) {
                $errores[] = "Nodo #$n: el elemento debe ser un Feature.";

                continue;
            }

            $props = $feature['properties'] ?? [];
            $geom = $feature['geometry'] ?? [];
            if (! is_array($props)) {
                $props = [];
            }
            if (! is_array($geom)) {
                $geom = [];
            }
            $codigo = isset($props['code']) ? trim((string) $props['code']) : '';

            if ($codigo === '') {
                $errores[] = "Nodo #$n: falta properties.code.";

                continue;
            }
            if (isset($codigos[$codigo])) {
                $errores[] = "Nodo $codigo: código duplicado.";

                continue;
            }
            $codigos[$codigo] = true;

            if (($geom['type'] ?? null) !== 'Point'
                || ! isset($geom['coordinates'][0], $geom['coordinates'][1])
                || ! is_numeric($geom['coordinates'][0])
                || ! is_numeric($geom['coordinates'][1])) {
                $errores[] = "Nodo $codigo: la geometría debe ser un Point con [lng, lat].";

                continue;
            }

            // GeoJSON viene como [lng, lat]: se invierte aquí y en ningún otro lugar.
            $lng = (float) $geom['coordinates'][0];
            $lat = (float) $geom['coordinates'][1];

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                $errores[] = "Nodo $codigo: coordenadas fuera de rango (¿lat y lng invertidas?).";

                continue;
            }

            $entrada = isset($props['entrance_of']) ? trim((string) $props['entrance_of']) : '';

            $nodos[] = [
                'code' => $codigo,
                'name' => (string) ($props['name'] ?? $codigo),
                'latitude' => $lat,
                'longitude' => $lng,
                'is_reference' => (bool) ($props['reference'] ?? false),
                'type' => (string) ($props['type'] ?? 'punto'),
                'entrance_of' => $entrada !== '' ? $entrada : null,
            ];
        }

        $this->lanzarSiHayErrores($errores);

        return $nodos;
    }

    /**
     * Lee y valida el CSV de tramos.
     *
     * @return array<int, array{desde: string, hasta: string, tipo: string, accesible: bool}>
     *
     * @throws InvalidArgumentException Con todos los errores encontrados.
     */
    public function leerTramos(string $csv): array
    {
        $lineas = preg_split('/\R/', ltrim($csv, "\xEF\xBB\xBF"));
        if ($lineas === false) {
            throw new InvalidArgumentException('El CSV de tramos no pudo ser leído.');
        }

        $tramos = [];
        $errores = [];
        $encabezado = false;
        $pares = [];

        foreach ($lineas as $i => $linea) {
            $n = $i + 1;
            if (trim($linea) === '') {
                continue;
            }

            $campos = array_map('trim', str_getcsv($linea, ',', '"', '\\'));

            if (! $encabezado) {
                $encabezado = true;
                if (array_map('strtolower', $campos) !== ['desde', 'hasta', 'tipo', 'accesible']) {
                    $errores[] = 'El CSV debe comenzar con el encabezado: desde,hasta,tipo,accesible';
                }

                continue;
            }

            if (count($campos) !== 4) {
                $errores[] = "Línea $n: se esperaban 4 columnas.";

                continue;
            }

            [$desde, $hasta, $tipo, $accesible] = $campos;

            if ($desde === '' || $hasta === '' || $desde === $hasta) {
                $errores[] = "Línea $n: 'desde' y 'hasta' deben ser nodos distintos.";

                continue;
            }
            if (! in_array($tipo, Edge::TIPOS, true)) {
                $errores[] = "Línea $n: tipo '$tipo' inválido (".implode(', ', Edge::TIPOS).').';

                continue;
            }
            if (! in_array(strtolower($accesible), ['0', '1', 'true', 'false'], true)) {
                $errores[] = "Línea $n: 'accesible' debe ser 0/1 o true/false.";

                continue;
            }

            $par = $this->parCanonico($desde, $hasta);
            if (isset($pares[$par])) {
                $errores[] = "Línea $n: el tramo '{$desde}-{$hasta}' está duplicado.";

                continue;
            }
            $pares[$par] = true;

            $tramos[] = [
                'desde' => $desde,
                'hasta' => $hasta,
                'tipo' => $tipo,
                'accesible' => in_array(strtolower($accesible), ['1', 'true'], true),
            ];
        }

        if (! $encabezado) {
            $errores[] = 'El CSV debe comenzar con el encabezado: desde,hasta,tipo,accesible';
        }

        $this->lanzarSiHayErrores($errores);

        return $tramos;
    }

    /**
     * Guarda nodos, entradas de edificios y tramos en una sola transacción: si
     * algo falla, no queda nada a medias.
     *
     * @return array{nodos: int, tramos: int}
     *
     * @throws RuntimeException Si un nodo apunta a un edificio, o un tramo a un nodo, que no existe.
     */
    public function importar(array $nodos, array $tramos): array
    {
        return DB::transaction(function () use ($nodos, $tramos): array {
            $this->validarReferencias($nodos, $tramos);

            foreach ($nodos as $n) {
                Node::updateOrCreate(['code' => $n['code']], [
                    'name' => $n['name'],
                    'latitude' => $n['latitude'],
                    'longitude' => $n['longitude'],
                    'type' => $n['type'],
                    'is_reference' => $n['is_reference'],
                ]);
            }

            $porCodigo = Node::query()->get(['id', 'code', 'latitude', 'longitude'])->keyBy('code');

            // Entradas de edificios: el edificio debe existir (se crea en el admin).
            foreach ($nodos as $n) {
                if ($n['entrance_of'] === null) {
                    continue;
                }

                $edificio = DB::table('buildings')->where('code', $n['entrance_of']);
                if (! $edificio->exists()) {
                    throw new RuntimeException("Nodo {$n['code']}: el edificio '{$n['entrance_of']}' no existe.");
                }

                $edificio->update(['entrance_node_id' => $porCodigo[$n['code']]->id]);
            }

            foreach ($tramos as $t) {
                $a = $porCodigo[$t['desde']] ?? throw new RuntimeException("Tramo: el nodo '{$t['desde']}' no existe.");
                $b = $porCodigo[$t['hasta']] ?? throw new RuntimeException("Tramo: el nodo '{$t['hasta']}' no existe.");

                // Un tramo A-B y B-A es el mismo: se busca en ambos sentidos.
                $existente = Edge::query()
                    ->where(fn ($q) => $q->where('node_a_id', $a->id)->where('node_b_id', $b->id))
                    ->orWhere(fn ($q) => $q->where('node_a_id', $b->id)->where('node_b_id', $a->id))
                    ->first();

                // No se incluye is_active: reimportar NO debe reactivar un tramo
                // que el administrador bloqueó (HU-14).
                $datos = [
                    'type' => $t['tipo'],
                    'distance' => round(Geo::haversine($a->latitude, $a->longitude, $b->latitude, $b->longitude), 2),
                    'is_accessible' => $t['accesible'],
                ];

                if ($existente) {
                    $existente->update($datos);
                } else {
                    Edge::create($datos + ['node_a_id' => $a->id, 'node_b_id' => $b->id]);
                }
            }

            return ['nodos' => count($nodos), 'tramos' => count($tramos)];
        });
    }

    /**
     * Valida todas las referencias cruzadas antes de ejecutar la primera escritura.
     *
     * @throws RuntimeException Con todos los errores encontrados.
     */
    private function validarReferencias(array $nodos, array $tramos): void
    {
        $errores = [];
        $codigosImportados = [];
        $codigosExistentes = Node::query()->pluck('code')->all();
        $codigosDisponibles = array_fill_keys($codigosExistentes, true);
        $entradasPorEdificio = [];

        foreach ($nodos as $n) {
            $codigo = trim((string) ($n['code'] ?? ''));
            if ($codigo === '') {
                $errores[] = 'Hay un nodo sin código.';

                continue;
            }

            if (isset($codigosImportados[$codigo])) {
                $errores[] = "Nodo $codigo: código duplicado.";
            }
            $codigosImportados[$codigo] = true;
            $codigosDisponibles[$codigo] = true;

            $entrada = trim((string) ($n['entrance_of'] ?? ''));
            if ($entrada === '') {
                continue;
            }

            $edificio = DB::table('buildings')->where('code', $entrada)->first(['id']);
            if ($edificio === null) {
                $errores[] = "Nodo {$codigo}: el edificio '{$entrada}' no existe.";
            } elseif (isset($entradasPorEdificio[$entrada]) && $entradasPorEdificio[$entrada] !== $codigo) {
                $errores[] = "Edificio {$entrada}: tiene más de un nodo de entrada ({$entradasPorEdificio[$entrada]} y {$codigo}).";
            } else {
                $entradasPorEdificio[$entrada] = $codigo;
            }
        }

        $pares = [];
        foreach ($tramos as $i => $tramo) {
            $desde = trim((string) ($tramo['desde'] ?? ''));
            $hasta = trim((string) ($tramo['hasta'] ?? ''));
            $tipo = (string) ($tramo['tipo'] ?? '');
            $linea = $i + 1;

            if ($desde === '' || $hasta === '' || $desde === $hasta) {
                $errores[] = "Tramo #$linea: 'desde' y 'hasta' deben ser nodos distintos.";
            } else {
                if (! isset($codigosDisponibles[$desde])) {
                    $errores[] = "Tramo: el nodo '{$desde}' no existe.";
                }
                if (! isset($codigosDisponibles[$hasta])) {
                    $errores[] = "Tramo: el nodo '{$hasta}' no existe.";
                }

                $par = $this->parCanonico($desde, $hasta);
                if (isset($pares[$par])) {
                    $errores[] = "Tramo #$linea: el tramo '{$desde}-{$hasta}' está duplicado.";
                } else {
                    $pares[$par] = true;
                }
            }

            if (! in_array($tipo, Edge::TIPOS, true)) {
                $errores[] = "Tramo #$linea: tipo '{$tipo}' inválido (".implode(', ', Edge::TIPOS).').';
            }
        }

        if ($errores !== []) {
            throw new RuntimeException(implode("\n", $errores));
        }
    }

    private function parCanonico(string $desde, string $hasta): string
    {
        $a = trim($desde);
        $b = trim($hasta);

        return $a < $b ? "{$a}|{$b}" : "{$b}|{$a}";
    }

    /** @param  string[]  $errores */
    private function lanzarSiHayErrores(array $errores): void
    {
        if ($errores !== []) {
            throw new InvalidArgumentException(implode("\n", $errores));
        }
    }
}
