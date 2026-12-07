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
     *         Caja del campus. Si se informa, cada vértice debe caer dentro:
     *         atrapa las coordenadas con lat y lng invertidas.
     * @return array<int, array{0: float, 1: float}> Vértices [lat, lng], sin repetir el de cierre.
     *
     * @throws InvalidArgumentException  Con un mensaje apto para mostrar al administrador.
     */
    public static function desdeTexto(string $texto, ?array $limites = null): array
    {
        $datos = json_decode(trim($texto), true);
        if (!is_array($datos)) {
            throw new InvalidArgumentException('El texto no es un GeoJSON válido (JSON mal formado).');
        }

        $geometria = self::extraerGeometria($datos);
        $tipo = $geometria['type'] ?? null;

        if ($tipo === 'MultiPolygon') {
            throw new InvalidArgumentException('Se pegó un MultiPolygon: dibuja un solo contorno por edificio.');
        }
        if ($tipo !== 'Polygon') {
            throw new InvalidArgumentException('La geometría debe ser un Polygon' . ($tipo ? " (se recibió $tipo)." : '.'));
        }

        $anillo = $geometria['coordinates'][0] ?? null; // contorno exterior; se ignoran los huecos
        if (!is_array($anillo) || $anillo === []) {
            throw new InvalidArgumentException('El polígono no tiene coordenadas.');
        }

        foreach ($anillo as $i => $punto) {
            $n = $i + 1;
            if (!is_array($punto) || !isset($punto[0], $punto[1]) || !is_numeric($punto[0]) || !is_numeric($punto[1])) {
                throw new InvalidArgumentException("Vértice $n: debe ser un par [lng, lat] numérico.");
            }

            [$lng, $lat] = [(float) $punto[0], (float) $punto[1]];

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw new InvalidArgumentException("Vértice $n: coordenadas fuera de rango (¿lat y lng invertidas?).");
            }
            if ($limites !== null && !self::dentroDeLimites($lat, $lng, $limites)) {
                throw new InvalidArgumentException("Vértice $n: está fuera del campus (¿lat y lng invertidas?).");
            }
        }

        $vertices = Geo::anilloGeoJsonALatLng($anillo);

        // GeoJSON repite el primer vértice al final para cerrar el anillo.
        if (count($vertices) > 1 && $vertices[0] === $vertices[count($vertices) - 1]) {
            array_pop($vertices);
        }

        if (count($vertices) < 3) {
            throw new InvalidArgumentException('El polígono necesita al menos 3 vértices distintos.');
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
            if (!is_array($features) || count($features) !== 1) {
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
}
