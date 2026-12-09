<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FloorRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Services\Admin\FloorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FloorController extends Controller
{
    public function index(Building $building): View
    {
        $floors = $building->floors()->withCount('rooms')->orderBy('number')->paginate(20);

        return view('admin.floors.index', compact('building', 'floors'));
    }

    public function create(Building $building): View
    {
        return view('admin.floors.form', [
            'building' => $building,
            'floor' => new Floor,
        ]);
    }

    public function store(
        FloorRequest $request,
        Building $building,
        FloorService $service
    ): RedirectResponse {
        $service->store($building, $request->validated());

        return redirect()->route('admin.buildings.floors.index', $building)
            ->with('status', 'Piso creado.');
    }

    public function edit(Building $building, Floor $floor): View
    {
        return view('admin.floors.form', compact('building', 'floor'));
    }

    public function update(
        FloorRequest $request,
        Building $building,
        Floor $floor,
        FloorService $service
    ): RedirectResponse {
        $service->update($floor, $request->validated());

        return redirect()->route('admin.buildings.floors.index', $building)
            ->with('status', 'Piso actualizado.');
    }

    public function destroy(
        Building $building,
        Floor $floor,
        FloorService $service
    ): RedirectResponse {
        $service->delete($floor);

        return redirect()->route('admin.buildings.floors.index', $building)
            ->with('status', 'Piso eliminado.');
    }
}
