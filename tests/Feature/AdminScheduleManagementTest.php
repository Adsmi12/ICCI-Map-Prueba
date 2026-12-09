<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Node;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_building_schedule_can_be_created_updated_and_deleted(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $building = Building::query()->where('code', 'DICI')->firstOrFail();
        $attributes = ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00'];

        $this->get(route('admin.buildings.schedules.index', $building))->assertOk();
        $this->get(route('admin.buildings.schedules.create', $building))->assertOk();
        $this->post(route('admin.buildings.schedules.store', $building), $attributes)
            ->assertRedirect(route('admin.buildings.schedules.index', $building))
            ->assertSessionHas('status', 'Horario creado.');

        $schedule = $building->schedules()->firstOrFail();
        $this->assertSame('09:00', substr($schedule->start_time, 0, 5));
        $this->get(route('admin.buildings.schedules.index', $building))
            ->assertOk()
            ->assertSee('Lunes')
            ->assertSee('09:00');
        $this->get(route('admin.buildings.schedules.edit', [$building, $schedule]))->assertOk();

        $otherBuilding = Building::query()->where('code', 'BIB')->firstOrFail();
        $foreignSchedule = $otherBuilding->schedules()->create([
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);
        $this->get(route('admin.buildings.schedules.edit', [$building, $foreignSchedule]))
            ->assertNotFound();

        $this->put(route('admin.buildings.schedules.update', [$building, $schedule]), [
            'day_of_week' => 2,
            'start_time' => '10:00',
            'end_time' => '13:00',
        ])->assertRedirect(route('admin.buildings.schedules.index', $building))
            ->assertSessionHas('status', 'Horario actualizado.');

        $schedule->refresh();
        $this->assertSame(2, $schedule->day_of_week);
        $this->assertSame('10:00', substr($schedule->start_time, 0, 5));

        $this->delete(route('admin.buildings.schedules.destroy', [$building, $schedule]))
            ->assertRedirect(route('admin.buildings.schedules.index', $building))
            ->assertSessionHas('status', 'Horario eliminado.');
        $this->assertModelMissing($schedule);
    }

    public function test_room_schedule_crud_is_scoped_to_its_room(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $room = Room::query()->firstOrFail();
        $floor = $room->floor;
        $building = $floor->building;
        $attributes = ['day_of_week' => 5, 'start_time' => '08:30', 'end_time' => '16:00'];
        $routeParameters = [$building, $floor, $room];
        $routeName = 'admin.buildings.floors.rooms.schedules';

        $this->get(route($routeName.'.index', $routeParameters))->assertOk();
        $this->get(route($routeName.'.create', $routeParameters))->assertOk();
        $this->post(route($routeName.'.store', $routeParameters), $attributes)
            ->assertRedirect(route($routeName.'.index', $routeParameters));

        $schedule = $room->schedules()->firstOrFail();
        $this->get(route($routeName.'.index', $routeParameters))
            ->assertOk()
            ->assertSee('Viernes')
            ->assertSee('08:30');
        $this->get(route($routeName.'.edit', [...$routeParameters, $schedule]))->assertOk();

        $buildingSchedule = $building->schedules()->create([
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);
        $this->get(route($routeName.'.edit', [...$routeParameters, $buildingSchedule]))
            ->assertNotFound();

        $this->put(route($routeName.'.update', [...$routeParameters, $schedule]), [
            'day_of_week' => 6,
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertRedirect(route($routeName.'.index', $routeParameters));
        $this->assertSame(6, $schedule->refresh()->day_of_week);

        $this->delete(route($routeName.'.destroy', [...$routeParameters, $schedule]))
            ->assertRedirect(route($routeName.'.index', $routeParameters));
        $this->assertModelMissing($schedule);
    }

    public function test_schedule_rejects_end_time_equal_to_or_before_start_time(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $this->actingAs(User::factory()->admin()->create());

        $building = Building::query()->where('code', 'DICI')->firstOrFail();

        foreach (['09:00', '08:59'] as $endTime) {
            $this->from(route('admin.buildings.schedules.create', $building))
                ->post(route('admin.buildings.schedules.store', $building), [
                    'day_of_week' => 1,
                    'start_time' => '09:00',
                    'end_time' => $endTime,
                ])
                ->assertRedirect(route('admin.buildings.schedules.create', $building))
                ->assertSessionHasErrors('end_time');
        }

        $this->from(route('admin.buildings.schedules.create', $building))
            ->post(route('admin.buildings.schedules.store', $building), [
                'day_of_week' => 8,
                'start_time' => '09:00',
                'end_time' => '10:00',
            ])
            ->assertRedirect(route('admin.buildings.schedules.create', $building))
            ->assertSessionHasErrors('day_of_week');

        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_public_schedule_status_is_null_without_hours_and_open_only_inside_the_time_block(): void
    {
        $this->seed(GrafoJugueteSeeder::class);
        $building = Building::query()->where('code', 'DICI')->firstOrFail();
        $room = Room::query()->firstOrFail();
        $building->schedules()->create([
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);
        $room->schedules()->create([
            'day_of_week' => 1,
            'start_time' => '10:00',
            'end_time' => '11:00',
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-07 09:00:00', config('app.timezone')));

        $graph = collect($this->getJson('/api/grafo')->assertOk()->json('data.edificios'));
        $publicBuilding = $graph->firstWhere('id', $building->id);
        $unscheduledBuilding = $graph->firstWhere('code', 'BIB');
        $publicRoom = collect($this->getJson('/api/grafo')->json('data.salas'))
            ->firstWhere('id', $room->id);

        $this->assertSame(['is_open' => true, 'label' => 'Abierto'], $publicBuilding['schedule']['status']);
        $this->assertSame([[
            'day_of_week' => 1,
            'day' => 'Lunes',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]], $publicBuilding['schedule']['blocks']);
        $this->assertSame([], $unscheduledBuilding['schedule']['blocks']);
        $this->assertNull($unscheduledBuilding['schedule']['status']);
        $this->assertSame(['is_open' => false, 'label' => 'Cerrado'], $publicRoom['schedule']['status']);

        $this->postJson('/api/ruta', [
            'origen' => ['nodo_id' => Node::query()->where('code', 'N01')->value('id')],
            'destino' => ['tipo' => 'building', 'id' => $building->id],
        ])->assertOk()->assertJsonPath('data.destino.schedule.status.label', 'Abierto');
        $this->postJson('/api/ruta', [
            'origen' => ['nodo_id' => Node::query()->where('code', 'N01')->value('id')],
            'destino' => ['tipo' => 'room', 'id' => $room->id],
        ])->assertOk()->assertJsonPath('data.destino.schedule.status.label', 'Cerrado');

        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00:00', config('app.timezone')));
        $closedStatus = collect($this->getJson('/api/grafo')->json('data.edificios'))
            ->firstWhere('id', $building->id)['schedule']['status'];
        $this->assertSame(['is_open' => false, 'label' => 'Cerrado'], $closedStatus);
    }

    public function test_guest_is_redirected_from_schedule_management(): void
    {
        $this->seed(GrafoJugueteSeeder::class);

        $building = Building::query()->where('code', 'DICI')->firstOrFail();

        $this->get(route('admin.buildings.schedules.index', $building))
            ->assertRedirect(route('admin.login'));
    }
}
