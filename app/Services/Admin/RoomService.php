<?php

namespace App\Services\Admin;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoomService
{
    public function store(Floor $floor, array $attributes): Room
    {
        return DB::transaction(function () use ($floor, $attributes): Room {
            $room = $floor->rooms()->create($attributes);
            $this->refreshSearchText($room);

            return $room;
        });
    }

    public function update(Room $room, array $attributes): Room
    {
        return DB::transaction(function () use ($room, $attributes): Room {
            $room->update($attributes);
            $this->refreshSearchText($room);

            return $room;
        });
    }

    public function delete(Room $room): void
    {
        DB::transaction(function () use ($room): void {
            $room->delete();
        });
    }

    public function refreshSearchTextForBuilding(Building $building): void
    {
        $building->rooms()
            ->with(['floor.building', 'placeType'])
            ->get()
            ->each(fn (Room $room) => $this->refreshSearchText($room));
    }

    public function refreshSearchTextForFloor(Floor $floor): void
    {
        $floor->rooms()
            ->with(['floor.building', 'placeType'])
            ->get()
            ->each(fn (Room $room) => $this->refreshSearchText($room));
    }

    private function refreshSearchText(Room $room): void
    {
        $room->load(['floor.building', 'placeType']);
        $room->search_text = Str::of(implode(' ', array_filter([
            $room->name,
            $room->textual_location,
            $room->floor->name,
            (string) $room->floor->number,
            $room->floor->building->name,
            $room->placeType->name,
            $room->description,
        ], static fn (?string $part): bool => $part !== null && trim($part) !== '')))
            ->squish()
            ->lower()
            ->ascii()
            ->toString();
        $room->search_text = mb_substr($room->search_text, 0, 255);
        $room->save();
    }
}
