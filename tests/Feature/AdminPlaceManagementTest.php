<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Node;
use App\Models\PlaceType;
use App\Models\User;
use App\Support\PoligonoGeoJson;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlaceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_building_crud_updates_search_text_and_public_grafo_immediately(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $attributes = $this->buildingAttributes();

        $this->post(route('admin.buildings.store'), $attributes)
            ->assertRedirect(route('admin.buildings.index'))
            ->assertSessionHas('status', 'Edificio creado.');

        $building = Building::query()->where('code', 'NUEVO')->firstOrFail();
        $this->assertSame('edificio nuevo edificio-nuevo nuevo facultad de ingenieria edificio academico', $building->search_text);
        $this->assertSame($attributes['entrance_node_id'], $building->entrance_node_id);

        $publicBuilding = collect($this->getJson('/api/grafo')->assertOk()->json('data.edificios'))
            ->firstWhere('code', 'NUEVO');
        $this->assertSame('Edificio nuevo', $publicBuilding['name']);
        $this->assertSame('edificio-academico', $publicBuilding['type']);
        $this->assertSame([
            [-18.49, -70.30],
            [-18.49, -70.29],
            [-18.48, -70.29],
            [-18.48, -70.30],
        ], $publicBuilding['polygon']);

        $attributes['name'] = 'Facultad renovada';
        $attributes['slug'] = 'facultad-renovada';
        $attributes['code'] = 'RENOVADA';
        $attributes['description'] = 'Edificio actualizado';
        $attributes['polygon_geojson'] = json_encode($this->polygon([
            [-70.31, -18.49],
            [-70.30, -18.49],
            [-70.30, -18.48],
            [-70.31, -18.48],
            [-70.31, -18.49],
        ]));

        $this->put(route('admin.buildings.update', $building), $attributes)
            ->assertRedirect(route('admin.buildings.index'))
            ->assertSessionHas('status', 'Edificio actualizado.');

        $building->refresh();
        $this->assertSame('facultad renovada facultad-renovada renovada edificio actualizado edificio academico', $building->search_text);
        $this->assertSame(-18.485, $building->center_lat);

        $publicBuildings = collect($this->getJson('/api/grafo')->assertOk()->json('data.edificios'));
        $updatedPublicBuilding = $publicBuildings->firstWhere('code', 'RENOVADA');
        $this->assertSame('Facultad renovada', $updatedPublicBuilding['name']);
        $this->assertSame('Edificio actualizado', $updatedPublicBuilding['description']);
        $this->assertSame(-70.305, $updatedPublicBuilding['center_lng']);
        $this->assertCount(4, $updatedPublicBuilding['polygon']);

        $this->delete(route('admin.buildings.destroy', $building))
            ->assertRedirect(route('admin.buildings.index'));

        $this->assertModelMissing($building);
        $this->assertNull(collect($this->getJson('/api/grafo')->json('data.edificios'))
            ->firstWhere('code', 'RENOVADA'));
    }

    public function test_building_form_rejects_invalid_polygon_missing_entry_and_wrong_place_type(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $attributes = $this->buildingAttributes();
        $attributes['polygon_geojson'] = '{"type":"Point","coordinates":[0,0]}';
        unset($attributes['entrance_node_id']);

        $this->from(route('admin.buildings.create'))
            ->post(route('admin.buildings.store'), $attributes)
            ->assertRedirect(route('admin.buildings.create'))
            ->assertSessionHasErrors(['polygon_geojson', 'entrance_node_id']);

        $attributes = $this->buildingAttributes();
        $attributes['place_type_id'] = PlaceType::query()->where('scope', 'room')->value('id');

        $this->from(route('admin.buildings.create'))
            ->post(route('admin.buildings.store'), $attributes)
            ->assertRedirect(route('admin.buildings.create'))
            ->assertSessionHasErrors('place_type_id');

        $this->assertDatabaseMissing('buildings', ['code' => 'NUEVO']);
    }

    public function test_admin_building_floor_and_room_forms_render(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $building = Building::query()->where('code', 'DICI')->firstOrFail();
        $floor = $building->floors()->firstOrFail();
        $this->post(route('admin.buildings.floors.rooms.store', [$building, $floor]), [
            'place_type_id' => PlaceType::query()->where('scope', 'room')->firstOrFail()->id,
            'name' => 'Sala de prueba',
        ])->assertRedirect();
        $room = $floor->rooms()->where('name', 'Sala de prueba')->firstOrFail();

        $this->get(route('admin.buildings.index'))->assertOk();
        $this->get(route('admin.buildings.create'))->assertOk();
        $this->get(route('admin.buildings.edit', $building))->assertOk();
        $this->get(route('admin.buildings.floors.index', $building))->assertOk();
        $this->get(route('admin.buildings.floors.create', $building))->assertOk();
        $this->get(route('admin.buildings.floors.edit', [$building, $floor]))->assertOk();
        $this->get(route('admin.buildings.floors.rooms.index', [$building, $floor]))->assertOk();
        $this->get(route('admin.buildings.floors.rooms.create', [$building, $floor]))->assertOk();
        $this->get(route('admin.buildings.floors.rooms.edit', [$building, $floor, $room]))->assertOk();
    }

    public function test_long_descriptions_do_not_overflow_search_text_columns(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $buildingAttributes = $this->buildingAttributes();
        $buildingAttributes['description'] = str_repeat('a', 500);
        $this->post(route('admin.buildings.store'), $buildingAttributes)->assertRedirect();

        $building = Building::query()->where('code', 'NUEVO')->firstOrFail();
        $this->assertSame(255, mb_strlen($building->search_text));

        $floor = $building->floors()->create([
            'number' => 1,
            'name' => 'Primer piso',
        ]);
        $this->post(route('admin.buildings.floors.rooms.store', [$building, $floor]), [
            'place_type_id' => PlaceType::query()->where('scope', 'room')->firstOrFail()->id,
            'name' => 'Sala nueva',
            'description' => str_repeat('b', 500),
        ])->assertRedirect();

        $room = $floor->rooms()->firstOrFail();
        $this->assertSame(255, mb_strlen($room->search_text));
    }

    public function test_floors_and_rooms_support_crud_refresh_search_text_and_enforce_floor_delete_rule(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $building = Building::query()->where('code', 'DICI')->firstOrFail();
        $roomType = PlaceType::query()->where('scope', 'room')->firstOrFail();
        $floorAttributes = [
            'number' => 3,
            'name' => 'Tercer piso',
            'description' => 'Piso nuevo',
            'plan_path' => null,
        ];

        $this->post(route('admin.buildings.floors.store', $building), $floorAttributes)
            ->assertRedirect(route('admin.buildings.floors.index', $building));

        $floor = $building->floors()->where('number', 3)->firstOrFail();
        $this->from(route('admin.buildings.floors.create', $building))
            ->post(route('admin.buildings.floors.store', $building), $floorAttributes)
            ->assertRedirect(route('admin.buildings.floors.create', $building))
            ->assertSessionHasErrors('number');

        $this->put(route('admin.buildings.floors.update', [$building, $floor]), [
            'number' => 4,
            'name' => 'Cuarto piso',
            'description' => 'Piso actualizado',
            'plan_path' => 'plans/floor-4.png',
        ])->assertRedirect(route('admin.buildings.floors.index', $building));

        $floor->refresh();
        $this->assertSame(4, $floor->number);
        $this->assertSame('plans/floor-4.png', $floor->plan_path);

        $roomAttributes = [
            'place_type_id' => $roomType->id,
            'name' => 'Laboratorio nuevo',
            'description' => 'Laboratorio de Ingeniería',
            'textual_location' => 'Junto a la escalera',
            'plan_x' => '45.25',
            'plan_y' => '50.50',
        ];

        $this->post(route('admin.buildings.floors.rooms.store', [$building, $floor]), $roomAttributes)
            ->assertRedirect(route('admin.buildings.floors.rooms.index', [$building, $floor]));

        $room = $floor->rooms()->where('name', 'Laboratorio nuevo')->firstOrFail();
        $this->assertSame($floor->id, $room->floor_id);
        $this->assertSame('laboratorio nuevo junto a la escalera cuarto piso 4 departamento de ingenieria en computacion e informatica oficina laboratorio de ingenieria', $room->search_text);

        $this->put(route('admin.buildings.floors.update', [$building, $floor]), [
            'number' => 5,
            'name' => 'Quinto piso',
            'description' => 'Piso actualizado',
            'plan_path' => 'plans/floor-5.png',
        ])->assertRedirect(route('admin.buildings.floors.index', $building));

        $room->refresh();
        $this->assertStringContainsString('quinto piso 5', $room->search_text);
        $this->assertStringNotContainsString('cuarto piso 4', $room->search_text);

        $this->put(route('admin.buildings.update', $building), [
            'place_type_id' => $building->place_type_id,
            'name' => 'Departamento renovado',
            'slug' => $building->slug,
            'code' => $building->code,
            'description' => $building->description,
            'polygon_geojson' => PoligonoGeoJson::aTexto($building->polygon),
            'has_interior' => $building->has_interior ? '1' : '0',
            'detail_level' => $building->detail_level,
            'entrance_node_id' => $building->entrance_node_id,
        ])->assertRedirect(route('admin.buildings.index'));

        $room->refresh();
        $this->assertStringContainsString('departamento renovado', $room->search_text);
        $this->assertStringNotContainsString('departamento de ingenieria', $room->search_text);

        $this->put(route('admin.buildings.floors.rooms.update', [$building, $floor, $room]), [
            ...$roomAttributes,
            'name' => 'Laboratorio renovado',
        ])->assertRedirect(route('admin.buildings.floors.rooms.index', [$building, $floor]));

        $room->refresh();
        $this->assertSame('laboratorio renovado junto a la escalera quinto piso 5 departamento renovado oficina laboratorio de ingenieria', $room->search_text);

        $this->from(route('admin.buildings.floors.index', $building))
            ->delete(route('admin.buildings.floors.destroy', [$building, $floor]))
            ->assertRedirect(route('admin.buildings.floors.index', $building))
            ->assertSessionHasErrors('floor');
        $this->assertModelExists($floor);

        $this->delete(route('admin.buildings.floors.rooms.destroy', [$building, $floor, $room]))
            ->assertRedirect(route('admin.buildings.floors.rooms.index', [$building, $floor]));
        $this->assertModelMissing($room);

        $this->delete(route('admin.buildings.floors.destroy', [$building, $floor]))
            ->assertRedirect(route('admin.buildings.floors.index', $building));
        $this->assertModelMissing($floor);
    }

    public function test_nested_room_routes_do_not_accept_a_floor_from_another_building(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $building = Building::query()->where('code', 'DICI')->firstOrFail();
        $otherBuilding = Building::query()->where('code', 'BIB')->firstOrFail();
        $floor = $building->floors()->firstOrFail();

        $this->get(route('admin.buildings.floors.rooms.index', [$otherBuilding, $floor]))
            ->assertNotFound();
    }

    public function test_building_cannot_be_deleted_while_it_has_rooms(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $building = Building::query()->where('code', 'DICI')->firstOrFail();

        $this->from(route('admin.buildings.index'))
            ->delete(route('admin.buildings.destroy', $building))
            ->assertRedirect(route('admin.buildings.index'))
            ->assertSessionHasErrors('building');

        $this->assertModelExists($building);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildingAttributes(): array
    {
        return [
            'place_type_id' => PlaceType::query()->where('scope', 'building')->firstOrFail()->id,
            'name' => 'Edificio nuevo',
            'slug' => 'edificio-nuevo',
            'code' => 'NUEVO',
            'description' => 'Facultad de Ingeniería',
            'polygon_geojson' => json_encode($this->polygon([
                [-70.30, -18.49],
                [-70.29, -18.49],
                [-70.29, -18.48],
                [-70.30, -18.48],
                [-70.30, -18.49],
            ])),
            'has_interior' => '1',
            'detail_level' => 'full',
            'entrance_node_id' => Node::query()->where('code', 'N01')->value('id'),
        ];
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $coordinates
     * @return array{type: string, coordinates: array<int, array<int, array{0: float, 1: float}>>}
     */
    private function polygon(array $coordinates): array
    {
        return [
            'type' => 'Polygon',
            'coordinates' => [$coordinates],
        ];
    }
}
