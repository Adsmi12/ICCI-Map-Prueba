<?php

namespace App\Http\Requests;

use App\Models\Building;
use App\Rules\PoligonoGeoJsonRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $building = $this->route('building');
        $building = $building instanceof Building ? $building : null;
        $slug = Rule::unique('buildings', 'slug');
        $code = Rule::unique('buildings', 'code');

        if ($building !== null) {
            $slug->ignore($building);
            $code->ignore($building);
        }

        return [
            'place_type_id' => [
                'required',
                'integer',
                Rule::exists('place_types', 'id')->where('scope', 'building'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', $slug],
            'code' => ['required', 'string', 'max:20', $code],
            'description' => ['nullable', 'string'],
            'polygon_geojson' => ['bail', 'required', 'string', new PoligonoGeoJsonRule],
            'has_interior' => ['sometimes', 'boolean'],
            'detail_level' => ['required', Rule::in(['basic', 'full'])],
            'entrance_node_id' => [
                'required',
                'integer',
                Rule::exists('nodes', 'id')->where('is_active', true),
            ],
        ];
    }
}
