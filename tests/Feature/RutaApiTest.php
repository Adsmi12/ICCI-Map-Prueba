<?php

namespace Tests\Feature;

use App\Models\Edge;
use App\Models\Node;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * HU-05 · POST /api/ruta. Requiere haber ejecutado `php artisan install:api`
 * y cargado routes/api/*.php desde routes/api.php.
 */
class RutaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GrafoJugueteSeeder::class);
    }

    private function id(string $codigo): int
    {
        return Node::where('code', $codigo)->value('id');
    }

    private function pedir(array $datos)
    {
        return $this->postJson('/api/ruta', $datos);
    }

    private function edificio(string $codigo): int
    {
        return DB::table('buildings')->where('code', $codigo)->value('id');
    }

    public function test_ruta_a_un_edificio_termina_en_su_entrada_e_indica_el_edificio(): void
    {
        $dici = $this->edificio('DICI');
        $entrada = Node::where('code', 'N04')->firstOrFail();

        $r = $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'building', 'id' => $dici],
        ]);

        $r->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('error', null)
            ->assertJsonPath('data.destino.tipo', 'building')
            ->assertJsonPath('data.destino.edificio.id', $dici)
            ->assertJsonPath('data.destino.sala', null)
            ->assertJsonStructure(['data' => ['distancia_m', 'tiempo_s', 'puntos', 'avisos', 'destino']]);

        $this->assertSame([$entrada->latitude, $entrada->longitude], collect($r->json('data.puntos'))->last());
    }

    public function test_ruta_a_una_sala_llega_a_la_entrada_de_su_edificio_e_indica_la_sala(): void
    {
        $sala = DB::table('rooms')->value('id');

        $r = $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'room', 'id' => $sala],
        ])->assertOk();

        $entrada = Node::where('code', 'N04')->firstOrFail();
        $this->assertSame([$entrada->latitude, $entrada->longitude], collect($r->json('data.puntos'))->last());
        $r->assertJsonPath('data.destino.sala.nombre', 'Jefatura de Carrera ICCI')
            ->assertJsonPath('data.destino.sala.piso', 2)
            ->assertJsonPath('data.destino.edificio.id', $this->edificio('DICI'));
    }

    public function test_ruta_a_un_nodo_que_es_la_entrada_de_un_edificio_lo_indica(): void
    {
        $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'node', 'id' => $this->id('N04')],
        ])->assertOk()->assertJsonPath('data.destino.edificio.id', $this->edificio('DICI'));

        $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'node', 'id' => $this->id('N03')],
        ])->assertOk()->assertJsonPath('data.destino.edificio', null);
    }

    public function test_evitar_escaleras_toma_la_rampa_y_el_camino_es_mas_largo(): void
    {
        $datos = [
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'building', 'id' => $this->edificio('BIB')],
        ];

        $normal = $this->pedir($datos)->assertOk()->json('data.distancia_m');
        $sinEscaleras = $this->pedir($datos + ['evitar_escaleras' => true])->assertOk()->json('data.distancia_m');

        $this->assertGreaterThan($normal, $sinEscaleras);
    }

    public function test_origen_igual_a_destino_responde_ya_estas_aqui(): void
    {
        $this->pedir([
            'origen' => ['nodo_id' => $this->id('N02')],
            'destino' => ['tipo' => 'node', 'id' => $this->id('N02')],
        ])->assertJsonPath('ok', false)->assertJsonPath('error.codigo', 'YA_AQUI');
    }

    public function test_sin_ruta_responde_404(): void
    {
        foreach ([['N03', 'N04'], ['N06', 'N04']] as [$a, $b]) {
            Edge::where('node_a_id', $this->id($a))->where('node_b_id', $this->id($b))
                ->firstOrFail()->update(['is_active' => false]);
        }

        $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'building', 'id' => $this->edificio('DICI')],
        ])->assertStatus(404)->assertJsonPath('error.codigo', 'SIN_RUTA');
    }

    public function test_un_edificio_sin_entrada_no_tiene_donde_terminar_la_ruta(): void
    {
        DB::table('buildings')->where('code', 'DICI')->update(['entrance_node_id' => null]);

        $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'building', 'id' => $this->edificio('DICI')],
        ])->assertStatus(422)->assertJsonPath('error.codigo', 'DESTINO_INVALIDO');
    }

    public function test_datos_invalidos_responden_422_con_el_formato_de_la_api(): void
    {
        $this->pedir(['origen' => ['nodo_id' => 999999], 'destino' => ['tipo' => 'casa', 'id' => 1]])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.codigo', 'VALIDACION')
            ->assertJsonStructure(['error' => ['detalle' => ['origen.nodo_id', 'destino.tipo']]]);
    }

    public function test_incluye_los_avisos_vigentes_del_camino(): void
    {
        $tramo = Edge::where('node_a_id', $this->id('N03'))->where('node_b_id', $this->id('N04'))->firstOrFail();
        $ahora = now();

        DB::table('notices')->insert([
            ['title' => 'Obras en vereda norte', 'type' => 'advertencia', 'edge_id' => $tramo->id,
                'starts_at' => $ahora->copy()->subDay(), 'ends_at' => null, 'is_active' => true,
                'created_at' => $ahora, 'updated_at' => $ahora],
            ['title' => 'Aviso vencido', 'type' => 'info', 'edge_id' => $tramo->id,
                'starts_at' => $ahora->copy()->subDays(5), 'ends_at' => $ahora->copy()->subDay(), 'is_active' => true,
                'created_at' => $ahora, 'updated_at' => $ahora],
            ['title' => 'Aviso retirado', 'type' => 'info', 'edge_id' => $tramo->id,
                'starts_at' => $ahora->copy()->subDay(), 'ends_at' => null, 'is_active' => false,
                'created_at' => $ahora, 'updated_at' => $ahora],
        ]);

        $r = $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'node', 'id' => $this->id('N04')],
        ])->assertOk();

        $this->assertSame(['Obras en vereda norte'], array_column($r->json('data.avisos'), 'title'));
    }

    public function test_incluye_los_avisos_del_edificio_de_destino(): void
    {
        $dici = $this->edificio('DICI');
        $ahora = now();
        DB::table('notices')->insert([
            'title' => 'DICI en mantención', 'type' => 'advertencia', 'building_id' => $dici,
            'starts_at' => $ahora->copy()->subDay(), 'is_active' => true,
            'created_at' => $ahora, 'updated_at' => $ahora,
        ]);

        $r = $this->pedir([
            'origen' => ['nodo_id' => $this->id('N01')],
            'destino' => ['tipo' => 'building', 'id' => $dici],
        ])->assertOk();

        $this->assertSame(['DICI en mantención'], array_column($r->json('data.avisos'), 'title'));
    }
}
