<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuildingRequest;
use App\Models\Building;
use App\Models\Node;
use App\Models\PlaceType;
use App\Services\Admin\BuildingService;
use App\Support\PoligonoGeoJson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BuildingController extends Controller
{
    public function index(): View
    {
        $buildings = Building::query()
            ->with(['placeType', 'entranceNode'])
            ->withCount(['floors', 'rooms'])
            ->orderBy('name')
            ->paginate(20);

        return view('admin.buildings.index', compact('buildings'));
    }

    public function create(): View
    {
        return view('admin.buildings.form', [
            'building' => new Building,
            'placeTypes' => $this->placeTypes(),
            'nodes' => $this->activeNodes(),
            'polygonGeoJson' => '',
        ]);
    }

    public function store(BuildingRequest $request, BuildingService $service): RedirectResponse
    {
        $service->store($request->validated());

        return redirect()->route('admin.buildings.index')->with('status', 'Edificio creado.');
    }

    public function edit(Building $building): View
    {
        return view('admin.buildings.form', [
            'building' => $building,
            'placeTypes' => $this->placeTypes(),
            'nodes' => $this->activeNodes(),
            'polygonGeoJson' => $building->polygon === null
                ? ''
                : PoligonoGeoJson::aTexto($building->polygon),
        ]);
    }

    public function update(
        BuildingRequest $request,
        Building $building,
        BuildingService $service
    ): RedirectResponse {
        $service->update($building, $request->validated());

        return redirect()->route('admin.buildings.index')->with('status', 'Edificio actualizado.');
    }

    public function destroy(Building $building, BuildingService $service): RedirectResponse
    {
        $service->delete($building);

        return redirect()->route('admin.buildings.index')->with('status', 'Edificio eliminado.');
    }

    /** @return Collection<int, PlaceType> */
    private function placeTypes(): Collection
    {
        return PlaceType::query()->where('scope', 'building')->orderBy('name')->get();
    }

    /** @return Collection<int, Node> */
    private function activeNodes(): Collection
    {
        return Node::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }
}
