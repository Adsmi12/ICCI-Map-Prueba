<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Convierte el contorno de un edificio entre el GeoJSON que sale de QField o
 * geojson.io ([lng, lat]) y el formato que guarda la base de datos
 * (buildings.polygon = [[lat, lng], ...], orden de Leaflet).
 *
 * Acepta tres formas de GeoJSON con UN solo polígono:
 *   - una geometría   {"type": "Polygon", "coordinates": [...]}
 *   - un Feature      {"type": "Feature", "geometry": {...}}
 *   - un FeatureCollection con un único Feature (lo que exporta geojson.io)
 */
class PoligonoGeoJson
{
    /**
     * @param  ?array{lat: array{0: float, 1: float}, lng: array{0: float, 1: float}}  $limites
     *                                                                                           Caja del campus. Si se informa, cada vértice debe caer dentro:
     *                                                                                           atrapa las coordenadas con lat y lng invertidas.
     * @return array<int, array{0: float, 1: float}> Vértices [lat, lng], sin repetir el de cierre.
     *
     * @throws InvalidArgumentException Con un mensaje apto para mostrar al administrador.
     */
    public static function desdeTexto(string $texto, ?array $limites = null): array
    {
        $datos = json_decode(trim($texto), true);
        if (! is_array($datos)) {
            throw new InvalidArgumentException('El texto no es un GeoJSON válido (JSON mal formado).');
        }

        $geometria = self::extraerGeometria($datos);
        $tipo = $geometria['type'] ?? null;

        if ($tipo === 'MultiPolygon') {
            throw new InvalidArgumentException('Se pegó un MultiPolygon: dibuja un solo contorno por edificio.');
        }
        if ($tipo !== 'Polygon') {
            throw new InvalidArgumentException('La geometría debe ser un Polygon'.($tipo ? " (se recibió $tipo)." : '.'));
        }

        $anillo = $geometria['coordinates'][0] ?? null; // contorno exterior; se ignoran los huecos
        if (! is_array($anillo) || $anillo === []) {
            throw new InvalidArgumentException('El polígono no tiene coordenadas.');
        }

        foreach ($anillo as $i => $punto) {
            $n = $i + 1;
            if (! is_array($punto) || ! isset($punto[0], $punto[1]) || ! is_numeric($punto[0]) || ! is_numeric($punto[1])) {
                throw new InvalidArgumentException("Vértice $n: debe ser un par [lng, lat] numérico.");
            }

            [$lng, $lat] = [(float) $punto[0], (float) $punto[1]];

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw new InvalidArgumentException("Vértice $n: coordenadas fuera de rango (¿lat y lng invertidas?).");
            }
            if ($limites !== null && ! self::dentroDeLimites($lat, $lng, $limites)) {
                throw new InvalidArgumentException("Vértice $n: está fuera del campus (¿lat y lng invertidas?).");
            }
        }

        if (count($anillo) < 4) {
            throw new InvalidArgumentException('El polígono necesita al menos 3 vértices distintos y un anillo exterior cerrado.');
        }

        $primero = $anillo[0];
        $ultimo = $anillo[count($anillo) - 1];
        if ((float) $primero[0] !== (float) $ultimo[0] || (float) $primero[1] !== (float) $ultimo[1]) {
            throw new InvalidArgumentException('El anillo exterior debe cerrar repitiendo el primer vértice.');
        }

        $vertices = Geo::anilloGeoJsonALatLng($anillo);

        // GeoJSON repite el primer vértice al final para cerrar el anillo.
        if (count($vertices) > 1 && $vertices[0] === $vertices[count($vertices) - 1]) {
            array_pop($vertices);
        }

        $verticesUnicos = array_unique(array_map(
            static fn (array $vertice): string => $vertice[0].'|'.$vertice[1],
            $vertices
        ));

        if (count($verticesUnicos) < 3) {
            throw new InvalidArgumentException('El polígono necesita al menos 3 vértices distintos.');
        }

        if (self::areaCero($vertices)) {
            throw new InvalidArgumentException('El polígono debe encerrar un área.');
        }

        if (self::anilloSeCruza($vertices)) {
            throw new InvalidArgumentException('El contorno del polígono no puede cruzarse a sí mismo.');
        }

        return $vertices;
    }

    /**
     * Texto GeoJSON de un polígono guardado: para mostrarlo al editar el edificio.
     *
     * @param  array<int, array{0: float, 1: float}>  $vertices  [lat, lng]
     */
    public static function aTexto(array $vertices): string
    {
        $anillo = array_map(static fn (array $v): array => [$v[1], $v[0]], $vertices);
        $anillo[] = $anillo[0]; // cerrar el anillo

        return json_encode(['type' => 'Polygon', 'coordinates' => [$anillo]], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Centro aproximado (promedio de vértices); basta para edificios pequeños
     * y alimenta buildings.center_lat / center_lng.
     *
     * @param  array<int, array{0: float, 1: float}>  $vertices  [lat, lng]
     * @return array{0: float, 1: float} [lat, lng]
     */
    public static function centro(array $vertices): array
    {
        $n = count($vertices);

        return [
            array_sum(array_column($vertices, 0)) / $n,
            array_sum(array_column($vertices, 1)) / $n,
        ];
    }

    private static function extraerGeometria(array $datos): array
    {
        $tipo = $datos['type'] ?? null;

        if ($tipo === 'FeatureCollection') {
            $features = $datos['features'] ?? [];
            if (! is_array($features) || count($features) !== 1) {
                $n = is_array($features) ? count($features) : 0;
                throw new InvalidArgumentException("El GeoJSON debe traer exactamente un polígono (trae $n).");
            }

            return self::extraerGeometria($features[0]);
        }

        if ($tipo === 'Feature') {
            return $datos['geometry'] ?? [];
        }

        return $datos;
    }

    private static function dentroDeLimites(float $lat, float $lng, array $limites): bool
    {
        return $lat >= $limites['lat'][0] && $lat <= $limites['lat'][1]
            && $lng >= $limites['lng'][0] && $lng <= $limites['lng'][1];
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $vertices  [lat, lng]
     */
    private static function areaCero(array $vertices): bool
    {
        $areaDoble = 0.0;
        $cantidad = count($vertices);

        for ($i = 0; $i < $cantidad; $i++) {
            $siguiente = ($i + 1) % $cantidad;
            $areaDoble += ($vertices[$i][1] * $vertices[$siguiente][0])
                - ($vertices[$siguiente][1] * $vertices[$i][0]);
        }

        return abs($areaDoble) <= 1.0e-14;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $vertices  [lat, lng]
     */
    private static function anilloSeCruza(array $vertices): bool
    {
        $cantidad = count($vertices);

        for ($i = 0; $i < $cantidad; $i++) {
            $siguienteI = ($i + 1) % $cantidad;

            for ($j = $i + 1; $j < $cantidad; $j++) {
                $siguienteJ = ($j + 1) % $cantidad;

                if ($j === $siguienteI || ($i === 0 && $siguienteJ === 0)) {
                    continue;
                }

                if (self::segmentosSeCruzan(
                    $vertices[$i],
                    $vertices[$siguienteI],
                    $vertices[$j],
                    $vertices[$siguienteJ]
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array{0: float, 1: float}  $a  [lat, lng]
     * @param  array{0: float, 1: float}  $b  [lat, lng]
     * @param  array{0: float, 1: float}  $c  [lat, lng]
     * @param  array{0: float, 1: float}  $d  [lat, lng]
     */
    private static function segmentosSeCruzan(array $a, array $b, array $c, array $d): bool
    {
        $abC = self::orientacion($a, $b, $c);
        $abD = self::orientacion($a, $b, $d);
        $cdA = self::orientacion($c, $d, $a);
        $cdB = self::orientacion($c, $d, $b);
        $epsilon = 1.0e-12;

        if ((($abC > $epsilon && $abD < -$epsilon) || ($abC < -$epsilon && $abD > $epsilon))
            && (($cdA > $epsilon && $cdB < -$epsilon) || ($cdA < -$epsilon && $cdB > $epsilon))) {
            return true;
        }

        return (abs($abC) <= $epsilon && self::sobreSegmento($a, $c, $b, $epsilon))
            || (abs($abD) <= $epsilon && self::sobreSegmento($a, $d, $b, $epsilon))
            || (abs($cdA) <= $epsilon && self::sobreSegmento($c, $a, $d, $epsilon))
            || (abs($cdB) <= $epsilon && self::sobreSegmento($c, $b, $d, $epsilon));
    }

    /**
     * @param  array{0: float, 1: float}  $a  [lat, lng]
     * @param  array{0: float, 1: float}  $b  [lat, lng]
     * @param  array{0: float, 1: float}  $c  [lat, lng]
     */
    private static function orientacion(array $a, array $b, array $c): float
    {
        return (($b[1] - $a[1]) * ($c[0] - $a[0]))
            - (($b[0] - $a[0]) * ($c[1] - $a[1]));
    }

    /**
     * @param  array{0: float, 1: float}  $a  [lat, lng]
     * @param  array{0: float, 1: float}  $punto  [lat, lng]
     * @param  array{0: float, 1: float}  $b  [lat, lng]
     */
    private static function sobreSegmento(array $a, array $punto, array $b, float $epsilon): bool
    {
        return $punto[0] >= min($a[0], $b[0]) - $epsilon
            && $punto[0] <= max($a[0], $b[0]) + $epsilon
            && $punto[1] >= min($a[1], $b[1]) - $epsilon
            && $punto[1] <= max($a[1], $b[1]) + $epsilon;
    }
}
