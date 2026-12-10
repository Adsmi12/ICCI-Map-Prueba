<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class NoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'type' => ['required', 'string', Rule::in(['info', 'advertencia'])],
            'building_id' => ['nullable', 'integer', Rule::exists('buildings', 'id')],
            'edge_id' => ['nullable', 'integer', Rule::exists('edges', 'id')],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'disables_target' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasBuilding = filled($this->input('building_id'));
                $hasEdge = filled($this->input('edge_id'));

                if ($hasBuilding === $hasEdge) {
                    $validator->errors()->add('target', 'Selecciona exactamente un edificio o un tramo.');
                }

                if ($this->boolean('disables_target') && ! $hasEdge) {
                    $validator->errors()->add(
                        'disables_target',
                        'La desactivación asociada solo está disponible para avisos dirigidos a un tramo.'
                    );
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'body' => 'detalle',
            'type' => 'tipo de aviso',
            'building_id' => 'edificio',
            'edge_id' => 'tramo',
            'starts_at' => 'inicio de vigencia',
            'ends_at' => 'fin de vigencia',
            'disables_target' => 'desactivación del tramo',
            'is_active' => 'estado de publicación',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ends_at.after' => 'El fin de vigencia debe ser posterior al inicio.',
            'type.in' => 'Selecciona un tipo de aviso válido.',
        ];
    }
}
