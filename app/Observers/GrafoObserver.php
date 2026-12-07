<?php

namespace App\Observers;

use App\Services\Routing\GraphLoader;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalida la caché del grafo cuando cambia un nodo o un tramo.
 *
 * ATENCIÓN (regla de revisión de PR): este observer solo se dispara con
 * métodos de MODELO ($tramo->update(), $tramo->save(), $tramo->delete()).
 * Las consultas masivas (Tramo::where(...)->update(), DB::table()) NO lo
 * disparan y dejarían el grafo desactualizado.
 */
class GrafoObserver
{
    public function __construct(private GraphLoader $loader)
    {
    }

    public function saved(Model $modelo): void
    {
        $this->loader->invalidar();
    }

    public function deleted(Model $modelo): void
    {
        $this->loader->invalidar();
    }
}
