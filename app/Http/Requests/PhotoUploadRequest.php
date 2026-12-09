<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PhotoUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,png,webp', 'extensions:jpg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['photo' => 'fotografía'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'photo.max' => 'La fotografía no puede superar los 2 MB.',
            'photo.mimes' => 'La fotografía debe estar en formato JPG, PNG o WebP.',
            'photo.extensions' => 'La fotografía debe tener extensión .jpg, .png o .webp.',
        ];
    }
}
