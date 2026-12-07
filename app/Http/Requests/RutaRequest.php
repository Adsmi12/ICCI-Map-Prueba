<?php

namespace App\Http\Requests;

use App\Services\Routing\LugarResolver;
use Illuminate\Validation\Rule;

/**
 * POST /api/ruta
 * { "origen": {"nodo_id": 1}, "destino": {"tipo": "room", "id": 5}, "evitar_escaleras": false }
 */
class RutaRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'origen' => ['required', 'array'],
            'origen.nodo_id' => ['required', 'integer', 'exists:nodes,id'],
            'destino' => ['required', 'array'],
            'destino.tipo' => ['required', Rule::in(LugarResolver::TIPOS)],
            'destino.id' => ['required', 'integer', 'min:1'],
            'evitar_escaleras' => ['sometimes', 'boolean'],
        ];
    }
}
