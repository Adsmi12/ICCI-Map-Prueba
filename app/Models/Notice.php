<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    protected $fillable = [
        'title',
        'body',
        'type',
        'building_id',
        'edge_id',
        'starts_at',
        'ends_at',
        'is_active',
        'disables_target',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'disables_target' => 'boolean',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function edge(): BelongsTo
    {
        return $this->belongsTo(Edge::class);
    }
}
