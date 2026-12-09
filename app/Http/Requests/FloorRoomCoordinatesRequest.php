<?php

namespace App\Http\Requests;

use App\Models\Floor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FloorRoomCoordinatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $floor = $this->route('floor');
        $floorId = $floor instanceof Floor ? $floor->getKey() : (int) $floor;

        return [
            'coordinates' => ['required', 'array', 'min:1'],
            'coordinates.*.room_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('rooms', 'id')->where('floor_id', $floorId),
            ],
            'coordinates.*.x' => ['present', 'nullable', 'numeric', 'between:0,100'],
            'coordinates.*.y' => ['present', 'nullable', 'numeric', 'between:0,100'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $coordinates = $this->input('coordinates', []);
                if (! is_array($coordinates)) {
                    return;
                }

                foreach ($coordinates as $index => $coordinate) {
                    if (! is_array($coordinate)) {
                        continue;
                    }

                    $hasX = isset($coordinate['x']) && $coordinate['x'] !== '';
                    $hasY = isset($coordinate['y']) && $coordinate['y'] !== '';

                    if ($hasX !== $hasY) {
                        $validator->errors()->add(
                            "coordinates.$index.y",
                            'Debes guardar ambas coordenadas o dejar ambas vacías.'
                        );
                    }
                }
            },
        ];
    }
}
