<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleRequest;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Schedule;
use App\Services\Admin\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoomScheduleController extends Controller
{
    public function index(
        Building $building,
        Floor $floor,
        Room $room,
        ScheduleService $service
    ): View {
        return view('admin.schedules.index', $this->viewData($building, $floor, $room) + [
            'schedules' => $service->forOwner($room),
        ]);
    }

    public function create(Building $building, Floor $floor, Room $room): View
    {
        return view('admin.schedules.form', $this->viewData($building, $floor, $room, new Schedule));
    }

    public function store(
        ScheduleRequest $request,
        Building $building,
        Floor $floor,
        Room $room,
        ScheduleService $service
    ): RedirectResponse {
        $service->store($room, $request->validated());

        return redirect()->route('admin.buildings.floors.rooms.schedules.index', [$building, $floor, $room])
            ->with('status', 'Horario creado.');
    }

    public function edit(Building $building, Floor $floor, Room $room, Schedule $schedule): View
    {
        return view('admin.schedules.form', $this->viewData($building, $floor, $room, $schedule));
    }

    public function update(
        ScheduleRequest $request,
        Building $building,
        Floor $floor,
        Room $room,
        Schedule $schedule,
        ScheduleService $service
    ): RedirectResponse {
        $service->update($schedule, $request->validated());

        return redirect()->route('admin.buildings.floors.rooms.schedules.index', [$building, $floor, $room])
            ->with('status', 'Horario actualizado.');
    }

    public function destroy(
        Building $building,
        Floor $floor,
        Room $room,
        Schedule $schedule,
        ScheduleService $service
    ): RedirectResponse {
        $service->delete($schedule);

        return redirect()->route('admin.buildings.floors.rooms.schedules.index', [$building, $floor, $room])
            ->with('status', 'Horario eliminado.');
    }

    /** @return array<string, mixed> */
    private function viewData(
        Building $building,
        Floor $floor,
        Room $room,
        ?Schedule $schedule = null
    ): array {
        return [
            'ownerName' => $room->name,
            'ownerDescription' => "{$building->name} · ".($floor->name ?: 'Piso '.$floor->number),
            'schedule' => $schedule ?? new Schedule,
            'routeBase' => 'admin.buildings.floors.rooms.schedules',
            'routeParameters' => ['building' => $building, 'floor' => $floor, 'room' => $room],
            'backUrl' => route('admin.buildings.floors.rooms.index', [$building, $floor]),
        ];
    }
}
