<?php

namespace App\Services\Admin;

use App\Models\Building;
use App\Models\Floor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FloorService
{
    public function __construct(private RoomService $rooms) {}

    public function store(Building $building, array $attributes): Floor
    {
        return DB::transaction(function () use ($building, $attributes): Floor {
            return $building->floors()->create($attributes);
        });
    }

    public function update(Floor $floor, array $attributes): Floor
    {
        return DB::transaction(function () use ($floor, $attributes): Floor {
            $floor->update($attributes);
            $this->rooms->refreshSearchTextForFloor($floor);

            return $floor;
        });
    }

    public function delete(Floor $floor): void
    {
        DB::transaction(function () use ($floor): void {
            if ($floor->rooms()->exists()) {
                throw ValidationException::withMessages([
                    'floor' => 'No se puede eliminar un piso que tiene salas.',
                ]);
            }

            $floor->delete();
        });
    }
}
