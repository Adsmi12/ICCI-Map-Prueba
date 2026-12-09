<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'day_of_week' => 'día de atención',
            'start_time' => 'hora de inicio',
            'end_time' => 'hora de término',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'end_time.after' => 'La hora de término debe ser posterior a la hora de inicio.',
        ];
    }
}
