<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Building extends Model
{
    protected $fillable = [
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
    ];

    protected function casts(): array
    {
        return [
            'polygon' => 'array',
            'center_lat' => 'float',
            'center_lng' => 'float',
            'has_interior' => 'boolean',
        ];
    }

    public function placeType(): BelongsTo
    {
        return $this->belongsTo(PlaceType::class);
    }

    public function entranceNode(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'entrance_node_id');
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class);
    }

    public function rooms(): HasManyThrough
    {
        return $this->hasManyThrough(Room::class, Floor::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function accessibilityReports(): HasMany
    {
        return $this->hasMany(AccessibilityReport::class);
    }
}
