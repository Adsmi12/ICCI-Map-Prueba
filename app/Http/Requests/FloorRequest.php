<?php

namespace App\Http\Requests;

use App\Models\Building;
use App\Models\Floor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FloorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $building = $this->route('building');
        $buildingId = $building instanceof Building ? $building->getKey() : $building;
        $floor = $this->route('floor');
        $number = Rule::unique('floors', 'number')->where('building_id', $buildingId);

        if ($floor instanceof Floor) {
            $number->ignore($floor);
        }

        return [
            'number' => ['required', 'integer', 'between:-32768,32767', $number],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'plan_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
