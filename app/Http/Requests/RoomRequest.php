<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'place_type_id' => [
                'required',
                'integer',
                Rule::exists('place_types', 'id')->where('scope', 'room'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'textual_location' => ['nullable', 'string', 'max:255'],
            'plan_x' => ['nullable', 'numeric', 'between:0,100'],
            'plan_y' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }
}
