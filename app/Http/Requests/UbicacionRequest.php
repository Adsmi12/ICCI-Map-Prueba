<?php

namespace App\Http\Requests;

/**
 * POST /api/ubicacion/resolver
 * { "lat": -18.4894, "lng": -70.2990, "precision": 12.5 }
 */
class UbicacionRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'precision' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
