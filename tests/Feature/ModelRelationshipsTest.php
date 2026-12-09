<?php

namespace Tests\Feature;

use App\Models\AccessibilityReport;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Notice;
use App\Models\Photo;
use App\Models\PlaceType;
use App\Models\Schedule;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_place_and_campus_models_expose_their_database_relationships(): void
    {
        $this->seed(GrafoJugueteSeeder::class);

        $building = Building::query()->where('code', 'DICI')->firstOrFail();
        $placeType = PlaceType::query()->findOrFail($building->place_type_id);
        $floor = Floor::query()->where('building_id', $building->id)->where('number', 2)->firstOrFail();
        $room = $floor->rooms()->firstOrFail();
        $roomPlaceType = PlaceType::query()->findOrFail($room->place_type_id);
        $edge = $building->entranceNode->edgesA()->first()
            ?? $building->entranceNode->edgesB()->firstOrFail();

        $buildingSchedule = Schedule::query()->create([
            'building_id' => $building->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);
        $roomSchedule = Schedule::query()->create([
            'room_id' => $room->id,
            'day_of_week' => 2,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
        ]);
        $buildingPhoto = Photo::query()->create([
            'building_id' => $building->id,
            'path' => 'buildings/dici.jpg',
        ]);
        $floorPhoto = Photo::query()->create([
            'floor_id' => $floor->id,
            'path' => 'floors/dici-2.jpg',
        ]);
        $roomPhoto = Photo::query()->create([
            'room_id' => $room->id,
            'path' => 'rooms/jefatura.jpg',
        ]);
        $buildingNotice = Notice::query()->create([
            'title' => 'Aviso edificio',
            'building_id' => $building->id,
        ]);
        $edgeNotice = Notice::query()->create([
            'title' => 'Aviso tramo',
            'edge_id' => $edge->id,
        ]);
        $buildingReport = AccessibilityReport::query()->create([
            'description' => 'Acceso con obstáculo',
            'building_id' => $building->id,
        ]);
        $roomReport = AccessibilityReport::query()->create([
            'description' => 'Espacio de circulación reducido',
            'room_id' => $room->id,
        ]);

        $this->assertTrue($placeType->buildings->contains($building));
        $this->assertTrue($roomPlaceType->rooms->contains($room));
        $this->assertSame($placeType->id, $building->placeType->id);
        $this->assertSame($building->id, $building->entranceNode->buildingEntrance->id);
        $this->assertTrue($building->floors->contains($floor));
        $this->assertTrue($building->rooms->contains($room));
        $this->assertTrue($building->schedules->contains($buildingSchedule));
        $this->assertTrue($building->photos->contains($buildingPhoto));
        $this->assertTrue($building->notices->contains($buildingNotice));
        $this->assertTrue($building->accessibilityReports->contains($buildingReport));
        $this->assertSame($building->id, $floor->building->id);
        $this->assertTrue($floor->rooms->contains($room));
        $this->assertTrue($floor->photos->contains($floorPhoto));
        $this->assertSame($floor->id, $room->floor->id);
        $this->assertSame($roomPlaceType->id, $room->placeType->id);
        $this->assertTrue($room->schedules->contains($roomSchedule));
        $this->assertTrue($room->photos->contains($roomPhoto));
        $this->assertTrue($room->accessibilityReports->contains($roomReport));
        $this->assertSame($building->id, $buildingSchedule->building->id);
        $this->assertSame($room->id, $roomSchedule->room->id);
        $this->assertSame($building->id, $buildingPhoto->building->id);
        $this->assertSame($floor->id, $floorPhoto->floor->id);
        $this->assertSame($room->id, $roomPhoto->room->id);
        $this->assertSame($building->id, $buildingNotice->building->id);
        $this->assertSame($edge->id, $edgeNotice->edge->id);
        $this->assertSame($building->id, $buildingReport->building->id);
        $this->assertSame($room->id, $roomReport->room->id);
        $this->assertIsArray($building->polygon);
        $this->assertIsBool($building->has_interior);
        $this->assertIsFloat($building->center_lat);
    }
}
