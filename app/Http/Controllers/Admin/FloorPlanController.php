<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FloorPlanUploadRequest;
use App\Http\Requests\FloorRoomCoordinatesRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Services\Admin\FloorPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FloorPlanController extends Controller
{
    public function edit(Building $building, Floor $floor): View
    {
        $floor->load(['rooms' => fn ($query) => $query->orderBy('name')]);
        $disk = Storage::disk('public');

        return view('admin.floors.plan', [
            'building' => $building,
            'floor' => $floor,
            'planUrl' => $floor->plan_path !== null && $disk->exists($floor->plan_path)
                ? $disk->url($floor->plan_path)
                : null,
        ]);
    }

    public function store(
        FloorPlanUploadRequest $request,
        Building $building,
        Floor $floor,
        FloorPlanService $service
    ): RedirectResponse {
        $service->upload($floor, $request->validated()['plan']);

        return redirect()->route('admin.buildings.floors.plan.edit', [$building, $floor])
            ->with('status', 'Plano del piso actualizado.');
    }

    public function updateCoordinates(
        FloorRoomCoordinatesRequest $request,
        Building $building,
        Floor $floor,
        FloorPlanService $service
    ): RedirectResponse {
        $service->updateRoomCoordinates($floor, $request->validated()['coordinates']);

        return redirect()->route('admin.buildings.floors.plan.edit', [$building, $floor])
            ->with('status', 'Ubicaciones de salas actualizadas.');
    }
}
