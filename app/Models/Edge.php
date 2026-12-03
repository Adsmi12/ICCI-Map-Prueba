<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['node_a_id', 'node_b_id', 'distance', 'type', 'is_active', 'is_accessible'])]
class Edge extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'distance' => 'decimal:2',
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

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function other(Node $node): ?Node
    {
        return match ($node->id) {
            $this->node_a_id => $this->nodeB,
            $this->node_b_id => $this->nodeA,
            default => null,
        };
    }
}
