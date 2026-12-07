<?php

namespace App\Models;

use App\Observers\GrafoObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conexión caminable entre dos nodos (se recorre en ambos sentidos).
 *
 * Para activar/desactivar usar SIEMPRE $edge->update([...]) y nunca consultas
 * masivas: así se dispara GrafoObserver y se limpia la caché del grafo.
 */
#[ObservedBy([GrafoObserver::class])]
class Edge extends Model
{
    public const TIPOS = ['vereda', 'pasillo', 'escalera', 'rampa'];

    protected $table = 'edges';

    protected $fillable = [
        'node_a_id',
        'node_b_id',
        'distance',
        'type',
        'is_active',
        'is_accessible',
    ];

    protected function casts(): array
    {
        return [
            'distance' => 'float',
            'is_active' => 'boolean',
            'is_accessible' => 'boolean',
        ];
    }

    public function nodeA(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'node_a_id');
    }

    public function nodeB(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'node_b_id');
    }

    /** Solo tramos habilitados. */
    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('is_active', true);
    }
}
