<?php

namespace App\Models;

use App\Observers\GrafoObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Punto del grafo peatonal EXTERIOR (esquina, cruce, hito, entrada de un edificio).
 */
#[ObservedBy([GrafoObserver::class])]
class Node extends Model
{
    protected $table = 'nodes';

    protected $fillable = [
        'code',
        'name',
        'latitude',
        'longitude',
        'type',
        'is_reference',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_reference' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Tramos donde este nodo es el extremo A. */
    public function edgesA(): HasMany
    {
        return $this->hasMany(Edge::class, 'node_a_id');
    }

    /** Tramos donde este nodo es el extremo B. */
    public function edgesB(): HasMany
    {
        return $this->hasMany(Edge::class, 'node_b_id');
    }

    public function buildingEntrance(): HasOne
    {
        return $this->hasOne(Building::class, 'entrance_node_id');
    }
}
