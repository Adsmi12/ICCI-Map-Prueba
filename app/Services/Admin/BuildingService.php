<?php

namespace App\Services\Admin;

use App\Models\Building;
use App\Models\PlaceType;
use App\Support\PoligonoGeoJson;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BuildingService
{
    public function __construct(private RoomService $rooms) {}

    public function store(array $attributes): Building
    {
        return DB::transaction(function () use ($attributes): Building {
            $building = Building::query()->create($this->attributesWithDerivedData($attributes));

            return $building->load(['placeType', 'entranceNode']);
        });
    }

    public function update(Building $building, array $attributes): Building
    {
        return DB::transaction(function () use ($building, $attributes): Building {
            $building->fill($this->attributesWithDerivedData($attributes));
            $building->save();
            $this->rooms->refreshSearchTextForBuilding($building);

            return $building->load(['placeType', 'entranceNode']);
        });
    }

    public function delete(Building $building): void
    {
        DB::transaction(function () use ($building): void {
            if ($building->rooms()->exists()) {
                throw ValidationException::withMessages([
                    'building' => 'No se puede eliminar un edificio que todavía tiene salas.',
                ]);
            }

            $building->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function attributesWithDerivedData(array $attributes): array
    {
        $polygonText = $attributes['polygon_geojson'] ?? null;
        unset($attributes['polygon_geojson']);

        $polygon = null;
        $center = null;

        if (filled($polygonText)) {
            $polygon = PoligonoGeoJson::desdeTexto(
                (string) $polygonText,
                config('campus.limites')
            );
            $center = PoligonoGeoJson::centro($polygon);
        }

        $placeType = PlaceType::query()->findOrFail((int) $attributes['place_type_id']);
        $attributes['polygon'] = $polygon;
        $attributes['center_lat'] = $center[0] ?? null;
        $attributes['center_lng'] = $center[1] ?? null;
        $attributes['has_interior'] = filter_var(
            $attributes['has_interior'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
        $attributes['search_text'] = $this->searchText([
            $attributes['name'],
            $attributes['slug'],
            $attributes['code'],
            $attributes['description'] ?? null,
            $placeType->name,
        ]);

        return $attributes;
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function searchText(array $parts): string
    {
        $text = implode(' ', array_filter(
            $parts,
            static fn (?string $part): bool => $part !== null && trim($part) !== ''
        ));

        return mb_substr(Str::of($text)->squish()->lower()->ascii()->toString(), 0, 255);
    }
}
