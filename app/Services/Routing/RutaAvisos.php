<?php

namespace App\Services\Routing;

use Illuminate\Support\Facades\DB;

/**
 * Busca los avisos vigentes que afectan a una ruta: los asociados a alguno de
 * sus tramos o a algún edificio cuya entrada está en el camino.
 *
 * Vigente = activo, ya iniciado y sin vencer (ends_at nulo o futuro).
 */
class RutaAvisos
{
    /** @return array<int, array<string, mixed>> */
    public function para(ResultadoRuta $ruta): array
    {
        // Edificios cuya entrada está en el camino.
        $edificios = DB::table('buildings')
            ->whereIn('entrance_node_id', $ruta->nodos)
            ->pluck('id')
            ->all();

        $ahora = now();

        return DB::table('notices')
            ->where('is_active', true)
            ->where('starts_at', '<=', $ahora)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $ahora))
            ->where(fn ($q) => $q->whereIn('edge_id', $ruta->tramosIds)->orWhereIn('building_id', $edificios))
            ->get(['id', 'title', 'body', 'type', 'building_id', 'edge_id'])
            ->map(fn ($aviso): array => (array) $aviso)
            ->all();
    }
}
