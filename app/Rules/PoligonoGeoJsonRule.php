<?php

namespace App\Rules;

use App\Support\PoligonoGeoJson;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * Valida en un FormRequest el GeoJSON pegado en el campo "polígono" del
 * edificio. Uso:  'polygon_geojson' => ['bail', 'required', 'string', new PoligonoGeoJsonRule()],
 *
 * En el controlador, después de validar, guardar con:
 *   $edificio->polygon = PoligonoGeoJson::desdeTexto($request->input('polygon_geojson'), config('campus.limites'));
 *   [$edificio->center_lat, $edificio->center_lng] = PoligonoGeoJson::centro($edificio->polygon);
 */
class PoligonoGeoJsonRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            PoligonoGeoJson::desdeTexto((string) $value, config('campus.limites'));
        } catch (InvalidArgumentException $e) {
            $fail($e->getMessage());
        }
    }
}
