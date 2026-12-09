<?php

namespace App\Services\Admin;

use App\Models\Floor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FloorPlanService
{
    /**
     * Store the replacement before changing the database so the current plan remains usable on failure.
     */
    public function upload(Floor $floor, UploadedFile $plan): void
    {
        $directory = "plans/floors/{$floor->getKey()}";
        $filename = Str::uuid()->toString().'.'.strtolower($plan->getClientOriginalExtension());
        $disk = Storage::disk('public');
        $newPath = $plan->storeAs($directory, $filename, 'public');

        if (! is_string($newPath)) {
            throw new RuntimeException('No se pudo guardar el archivo del plano.');
        }

        $previousPath = $floor->plan_path;

        try {
            DB::transaction(function () use ($floor, $newPath): void {
                if (! $floor->update(['plan_path' => $newPath])) {
                    throw new RuntimeException('No se pudo actualizar la ruta del plano del piso.');
                }
            });
        } catch (Throwable $exception) {
            if (! $disk->delete($newPath)) {
                throw new RuntimeException('Falló la carga y no se pudo limpiar el nuevo archivo del plano.', 0, $exception);
            }

            throw $exception;
        }

        $previousFilename = $previousPath === null ? null : pathinfo($previousPath, PATHINFO_FILENAME);
        $previousExtension = $previousPath === null ? null : strtolower(pathinfo($previousPath, PATHINFO_EXTENSION));
        if (
            $previousPath !== null
            && $previousPath !== $newPath
            && dirname($previousPath) === $directory
            && is_string($previousFilename)
            && Str::isUuid($previousFilename)
            && in_array($previousExtension, ['svg', 'png', 'jpg', 'jpeg'], true)
            && $disk->exists($previousPath)
            && ! $disk->delete($previousPath)
        ) {
            throw new RuntimeException('El plano se reemplazó, pero no se pudo borrar el archivo anterior.');
        }
    }

    /**
     * @param  array<int, array{room_id: int|string, x: int|float|string|null, y: int|float|string|null}>  $coordinates
     */
    public function updateRoomCoordinates(Floor $floor, array $coordinates): void
    {
        DB::transaction(function () use ($floor, $coordinates): void {
            $roomIds = array_map(
                static fn (array $coordinate): int => (int) $coordinate['room_id'],
                $coordinates
            );
            $rooms = $floor->rooms()
                ->whereKey($roomIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($rooms->count() !== count($roomIds)) {
                throw ValidationException::withMessages([
                    'coordinates' => 'Una o más salas ya no pertenecen a este piso.',
                ]);
            }

            foreach ($coordinates as $coordinate) {
                $room = $rooms->get((int) $coordinate['room_id']);
                $room->plan_x = $coordinate['x'];
                $room->plan_y = $coordinate['y'];
                $room->save();
            }
        });
    }
}
