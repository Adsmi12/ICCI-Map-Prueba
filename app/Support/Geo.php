<?php

namespace App\Support;

/**
 * Utilidades geográficas puras (sin framework, sin base de datos).
 *
 * CONVENCIÓN ÚNICA DE COORDENADAS: en todo el proyecto se usa [lat, lng],
 * igual que Leaflet. GeoJSON usa [lng, lat], así que SIEMPRE se convierte
 * con anilloGeoJsonALatLng() al leerlo.
 */
class Geo
{
    private const RADIO_TIERRA_M = 6371000.0;

    /**
     * Distancia en metros entre dos puntos (fórmula de Haversine).
     */
    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::RADIO_TIERRA_M * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Indica si un punto está dentro de un polígono (ray casting).
     *
     * @param  array<int, array{0: float, 1: float}>  $poligono  Vértices [lat, lng]
     */
    public static function puntoEnPoligono(float $lat, float $lng, array $poligono): bool
    {
        $dentro = false;
        $n = count($poligono);

        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$latI, $lngI] = $poligono[$i];
            [$latJ, $lngJ] = $poligono[$j];

            $cruza = (($lngI > $lng) !== ($lngJ > $lng))
                && ($lat < ($latJ - $latI) * ($lng - $lngI) / ($lngJ - $lngI) + $latI);

            if ($cruza) {
                $dentro = !$dentro;
            }
        }

        return $dentro;
    }

    /**
     * Convierte un anillo GeoJSON [[lng, lat], ...] a [[lat, lng], ...].
     *
     * @param  array<int, array{0: float, 1: float}>  $anillo
     * @return array<int, array{0: float, 1: float}>
     */
    public static function anilloGeoJsonALatLng(array $anillo): array
    {
        return array_map(
            static fn (array $p): array => [(float) $p[1], (float) $p[0]],
            $anillo
        );
    }
}
