<?php

namespace App\Services\Admin;

use App\Models\Building;
use App\Models\Room;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    /** @return Collection<int, Schedule> */
    public function forOwner(Building|Room $owner): Collection
    {
        return $owner->schedules()
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    /** @param array{day_of_week: int|string, start_time: string, end_time: string} $attributes */
    public function store(Building|Room $owner, array $attributes): Schedule
    {
        return DB::transaction(function () use ($owner, $attributes): Schedule {
            return $owner->schedules()->create($attributes);
        });
    }

    /** @param array{day_of_week: int|string, start_time: string, end_time: string} $attributes */
    public function update(Schedule $schedule, array $attributes): Schedule
    {
        return DB::transaction(function () use ($schedule, $attributes): Schedule {
            $schedule->update($attributes);

            return $schedule;
        });
    }

    public function delete(Schedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            $schedule->delete();
        });
    }
}
