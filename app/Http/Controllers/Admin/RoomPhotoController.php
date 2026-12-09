<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoOrderRequest;
use App\Http\Requests\PhotoUploadRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Photo;
use App\Models\Room;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoomPhotoController extends Controller
{
    public function index(
        Building $building,
        Floor $floor,
        Room $room,
        PhotoService $photos
    ): View {
        return view('admin.photos.index', $this->viewData($building, $floor, $room, $photos));
    }

    public function store(
        PhotoUploadRequest $request,
        Building $building,
        Floor $floor,
        Room $room,
        PhotoService $photos
    ): RedirectResponse {
        $photos->store($room, $request->validated()['photo']);

        return redirect()->route('admin.buildings.floors.rooms.photos.index', [$building, $floor, $room])
            ->with('status', 'Fotografía agregada.');
    }

    public function order(
        PhotoOrderRequest $request,
        Building $building,
        Floor $floor,
        Room $room,
        Photo $photo,
        PhotoService $photos
    ): RedirectResponse {
        $photos->reorder($room, $photo, $request->validated()['direction']);

        return redirect()->route('admin.buildings.floors.rooms.photos.index', [$building, $floor, $room])
            ->with('status', 'Orden de fotografías actualizado.');
    }

    public function destroy(
        Building $building,
        Floor $floor,
        Room $room,
        Photo $photo,
        PhotoService $photos
    ): RedirectResponse {
        $photos->delete($room, $photo);

        return redirect()->route('admin.buildings.floors.rooms.photos.index', [$building, $floor, $room])
            ->with('status', 'Fotografía eliminada.');
    }

    /** @return array<string, mixed> */
    private function viewData(
        Building $building,
        Floor $floor,
        Room $room,
        PhotoService $photos
    ): array {
        return [
            'ownerName' => $room->name,
            'ownerDescription' => $building->name.' · '.($floor->name ?: 'Piso '.$floor->number),
            'photos' => $photos->datosPublicos($photos->forOwner($room)),
            'routeBase' => 'admin.buildings.floors.rooms.photos',
            'routeParameters' => ['building' => $building, 'floor' => $floor, 'room' => $room],
            'backUrl' => route('admin.buildings.floors.rooms.index', [$building, $floor]),
        ];
    }
}
