<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleRequest;
use App\Models\Building;
use App\Models\Schedule;
use App\Services\Admin\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BuildingScheduleController extends Controller
{
    public function index(Building $building, ScheduleService $service): View
    {
        return view('admin.schedules.index', $this->viewData($building) + [
            'schedules' => $service->forOwner($building),
        ]);
    }

    public function create(Building $building): View
    {
        return view('admin.schedules.form', $this->viewData($building, new Schedule));
    }

    public function store(
        ScheduleRequest $request,
        Building $building,
        ScheduleService $service
    ): RedirectResponse {
        $service->store($building, $request->validated());

        return redirect()->route('admin.buildings.schedules.index', $building)
            ->with('status', 'Horario creado.');
    }

    public function edit(Building $building, Schedule $schedule): View
    {
        return view('admin.schedules.form', $this->viewData($building, $schedule));
    }

    public function update(
        ScheduleRequest $request,
        Building $building,
        Schedule $schedule,
        ScheduleService $service
    ): RedirectResponse {
        $service->update($schedule, $request->validated());

        return redirect()->route('admin.buildings.schedules.index', $building)
            ->with('status', 'Horario actualizado.');
    }

    public function destroy(
        Building $building,
        Schedule $schedule,
        ScheduleService $service
    ): RedirectResponse {
        $service->delete($schedule);

        return redirect()->route('admin.buildings.schedules.index', $building)
            ->with('status', 'Horario eliminado.');
    }

    /** @return array<string, mixed> */
    private function viewData(Building $building, ?Schedule $schedule = null): array
    {
        return [
            'ownerName' => $building->name,
            'ownerDescription' => 'Horario general del edificio',
            'schedule' => $schedule ?? new Schedule,
            'routeBase' => 'admin.buildings.schedules',
            'routeParameters' => ['building' => $building],
            'backUrl' => route('admin.buildings.index'),
        ];
    }
}
