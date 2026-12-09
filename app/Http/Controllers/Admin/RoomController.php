<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\PlaceType;
use App\Models\Room;
use App\Services\Admin\RoomService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Building $building, Floor $floor): View
    {
        $rooms = $floor->rooms()->with('placeType')->orderBy('name')->paginate(20);

        return view('admin.rooms.index', compact('building', 'floor', 'rooms'));
    }

    public function create(Building $building, Floor $floor): View
    {
        return view('admin.rooms.form', [
            'building' => $building,
            'floor' => $floor,
            'room' => new Room,
            'placeTypes' => $this->placeTypes(),
        ]);
    }

    public function store(
        RoomRequest $request,
        Building $building,
        Floor $floor,
        RoomService $service
    ): RedirectResponse {
        $service->store($floor, $request->validated());

        return redirect()->route('admin.buildings.floors.rooms.index', [$building, $floor])
            ->with('status', 'Sala creada.');
    }

    public function edit(Building $building, Floor $floor, Room $room): View
    {
        return view('admin.rooms.form', [
            'building' => $building,
            'floor' => $floor,
            'room' => $room,
            'placeTypes' => $this->placeTypes(),
        ]);
    }

    public function update(
        RoomRequest $request,
        Building $building,
        Floor $floor,
        Room $room,
        RoomService $service
    ): RedirectResponse {
        $service->update($room, $request->validated());

        return redirect()->route('admin.buildings.floors.rooms.index', [$building, $floor])
            ->with('status', 'Sala actualizada.');
    }

    public function destroy(
        Building $building,
        Floor $floor,
        Room $room,
        RoomService $service
    ): RedirectResponse {
        $service->delete($room);

        return redirect()->route('admin.buildings.floors.rooms.index', [$building, $floor])
            ->with('status', 'Sala eliminada.');
    }

    /** @return Collection<int, PlaceType> */
    private function placeTypes(): Collection
    {
        return PlaceType::query()->where('scope', 'room')->orderBy('name')->get();
    }
}
