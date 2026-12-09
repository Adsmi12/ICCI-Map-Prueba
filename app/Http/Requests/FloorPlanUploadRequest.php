<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FloorPlanUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return [
            'plan' => [
                'required',
                'file',
                'mimes:svg,png,jpg,jpeg',
                'extensions:svg,png,jpg,jpeg',
                'max:5120',
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['plan' => 'plano'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'plan.mimes' => 'El plano debe estar en formato SVG, PNG o JPG.',
            'plan.extensions' => 'El archivo debe tener extensión .svg, .png, .jpg o .jpeg.',
            'plan.max' => 'El plano no puede superar los 5 MB.',
        ];
    }
}
