<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'floor_id',
    'node_id',
    'place_type_id',
    'name',
    'description',
    'textual_location',
    'search_text',
])]
class Room extends Model
{
    use HasFactory;

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function placeType(): BelongsTo
    {
        return $this->belongsTo(PlaceType::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order');
    }

    public function accessibilityReports(): HasMany
    {
        return $this->hasMany(AccessibilityReport::class);
    }
}
