<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'place_type_id',
    'name',
    'slug',
    'code',
    'description',
    'polygon',
    'center_lat',
    'center_lng',
    'has_interior',
    'detail_level',
    'entrance_node_id',
    'search_text',
])]
class Building extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'polygon' => 'array',
            'has_interior' => 'boolean',
            'center_lat' => 'decimal:7',
            'center_lng' => 'decimal:7',
        ];
    }

    public function placeType(): BelongsTo
    {
        return $this->belongsTo(PlaceType::class);
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class);
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(Node::class);
    }

    public function rooms(): HasManyThrough
    {
        return $this->hasManyThrough(Room::class, Floor::class);
    }

    public function entranceNode(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'entrance_node_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order');
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function accessibilityReports(): HasMany
    {
        return $this->hasMany(AccessibilityReport::class);
    }

    public function scopeDetailed(Builder $query): Builder
    {
        return $query->where('detail_level', 'detailed');
    }
}
