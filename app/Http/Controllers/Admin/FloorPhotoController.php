<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoOrderRequest;
use App\Http\Requests\PhotoUploadRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Photo;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FloorPhotoController extends Controller
{
    public function index(Building $building, Floor $floor, PhotoService $photos): View
    {
        return view('admin.photos.index', $this->viewData($building, $floor, $photos));
    }

    public function store(
        PhotoUploadRequest $request,
        Building $building,
        Floor $floor,
        PhotoService $photos
    ): RedirectResponse {
        $photos->store($floor, $request->validated()['photo']);

        return redirect()->route('admin.buildings.floors.photos.index', [$building, $floor])
            ->with('status', 'Fotografía agregada.');
    }

    public function order(
        PhotoOrderRequest $request,
        Building $building,
        Floor $floor,
        Photo $photo,
        PhotoService $photos
    ): RedirectResponse {
        $photos->reorder($floor, $photo, $request->validated()['direction']);

        return redirect()->route('admin.buildings.floors.photos.index', [$building, $floor])
            ->with('status', 'Orden de fotografías actualizado.');
    }

    public function destroy(
        Building $building,
        Floor $floor,
        Photo $photo,
        PhotoService $photos
    ): RedirectResponse {
        $photos->delete($floor, $photo);

        return redirect()->route('admin.buildings.floors.photos.index', [$building, $floor])
            ->with('status', 'Fotografía eliminada.');
    }

    /** @return array<string, mixed> */
    private function viewData(Building $building, Floor $floor, PhotoService $photos): array
    {
        return [
            'ownerName' => $floor->name ?: 'Piso '.$floor->number,
            'ownerDescription' => $building->name,
            'photos' => $photos->datosPublicos($photos->forOwner($floor)),
            'routeBase' => 'admin.buildings.floors.photos',
            'routeParameters' => ['building' => $building, 'floor' => $floor],
            'backUrl' => route('admin.buildings.floors.index', $building),
        ];
    }
}
