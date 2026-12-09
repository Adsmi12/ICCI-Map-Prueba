<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoOrderRequest;
use App\Http\Requests\PhotoUploadRequest;
use App\Models\Building;
use App\Models\Photo;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BuildingPhotoController extends Controller
{
    public function index(Building $building, PhotoService $photos): View
    {
        return view('admin.photos.index', $this->viewData($building, $photos));
    }

    public function store(
        PhotoUploadRequest $request,
        Building $building,
        PhotoService $photos
    ): RedirectResponse {
        $photos->store($building, $request->validated()['photo']);

        return redirect()->route('admin.buildings.photos.index', $building)
            ->with('status', 'Fotografía agregada.');
    }

    public function order(
        PhotoOrderRequest $request,
        Building $building,
        Photo $photo,
        PhotoService $photos
    ): RedirectResponse {
        $photos->reorder($building, $photo, $request->validated()['direction']);

        return redirect()->route('admin.buildings.photos.index', $building)
            ->with('status', 'Orden de fotografías actualizado.');
    }

    public function destroy(
        Building $building,
        Photo $photo,
        PhotoService $photos
    ): RedirectResponse {
        $photos->delete($building, $photo);

        return redirect()->route('admin.buildings.photos.index', $building)
            ->with('status', 'Fotografía eliminada.');
    }

    /** @return array<string, mixed> */
    private function viewData(Building $building, PhotoService $photos): array
    {
        return [
            'ownerName' => $building->name,
            'ownerDescription' => 'Edificio',
            'photos' => $photos->datosPublicos($photos->forOwner($building)),
            'routeBase' => 'admin.buildings.photos',
            'routeParameters' => ['building' => $building],
            'backUrl' => route('admin.buildings.index'),
        ];
    }
}
