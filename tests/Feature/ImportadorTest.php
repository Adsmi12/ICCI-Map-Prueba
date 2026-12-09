<?php

namespace Tests\Feature;

use App\Models\Edge;
use App\Models\Node;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** HU-18 · php artisan campus:importar */
class ImportadorTest extends TestCase
{
    use RefreshDatabase;

    private function importar(?string $nodos = null, ?string $tramos = null): int
    {
        return Artisan::call('campus:importar', [
            '--nodos' => $nodos ?? database_path('data/ejemplo/nodos.geojson'),
            '--tramos' => $tramos ?? database_path('data/ejemplo/tramos.csv'),
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GrafoJugueteSeeder::class); // crea edificios e importa el grafo de ejemplo
    }

    public function test_carga_nodos_y_tramos(): void
    {
        $this->assertSame(12, Node::count());
        $this->assertSame(13, Edge::count());
    }

    public function test_asigna_la_entrada_de_cada_edificio(): void
    {
        $this->assertSame(Node::where('code', 'N04')->value('id'), DB::table('buildings')->where('code', 'DICI')->value('entrance_node_id'));
        $this->assertSame(Node::where('code', 'N10')->value('id'), DB::table('buildings')->where('code', 'BIB')->value('entrance_node_id'));
    }

    public function test_calcula_la_distancia_de_cada_tramo(): void
    {
        $this->assertSame(0, Edge::where('distance', '<=', 0)->where('type', 'vereda')->count());
        $this->assertGreaterThan(10, Edge::where('type', 'vereda')->min('distance'));
    }

    public function test_reejecutarlo_no_duplica_datos_ni_pierde_las_entradas(): void
    {
        $this->assertSame(0, $this->importar());
        $this->assertSame(0, $this->importar());

        $this->assertSame(12, Node::count());
        $this->assertSame(13, Edge::count());
        $this->assertNotNull(DB::table('buildings')->where('code', 'DICI')->value('entrance_node_id'));
    }

    public function test_reimportar_no_reactiva_un_tramo_bloqueado_por_el_admin(): void
    {
        $tramo = Edge::firstOrFail();
        $tramo->update(['is_active' => false]);

        $this->importar();

        $this->assertFalse($tramo->fresh()->is_active);
    }

    public function test_falla_con_un_mensaje_claro_si_un_tramo_usa_un_nodo_inexistente(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'tramos');
        file_put_contents($csv, "desde,hasta,tipo,accesible\nN01,N99,vereda,1\n");

        $this->assertSame(1, $this->importar(null, $csv));
        $this->assertStringContainsString("el nodo 'N99' no existe", Artisan::output());
        $this->assertSame(13, Edge::count()); // la transacción no dejó nada a medias
    }

    public function test_falla_si_la_entrada_apunta_a_un_edificio_que_no_existe(): void
    {
        $geojson = tempnam(sys_get_temp_dir(), 'nodos');
        file_put_contents($geojson, json_encode(['type' => 'FeatureCollection', 'features' => [[
            'type' => 'Feature',
            'properties' => ['code' => 'N50', 'name' => 'Puerta fantasma', 'entrance_of' => 'XYZ'],
            'geometry' => ['type' => 'Point', 'coordinates' => [-70.2990, -18.4894]],
        ]]]));
        $csv = tempnam(sys_get_temp_dir(), 'tramos');
        file_put_contents($csv, "desde,hasta,tipo,accesible\n");

        $this->assertSame(1, $this->importar($geojson, $csv));
        $this->assertStringContainsString("el edificio 'XYZ' no existe", Artisan::output());
        $this->assertSame(0, Node::where('code', 'N50')->count()); // se revirtió
    }

    public function test_falla_si_falta_un_archivo(): void
    {
        $this->assertSame(1, Artisan::call('campus:importar', ['--nodos' => '/no/existe.geojson']));
    }

    public function test_reune_errores_de_referencias_cruzadas_antes_de_persistir(): void
    {
        $geojson = tempnam(sys_get_temp_dir(), 'nodos');
        file_put_contents($geojson, json_encode([
            'type' => 'FeatureCollection',
            'features' => [[
                'type' => 'Feature',
                'properties' => ['code' => 'N50', 'entrance_of' => 'XYZ'],
                'geometry' => ['type' => 'Point', 'coordinates' => [-70.2990, -18.4894]],
            ]],
        ]));

        $csv = tempnam(sys_get_temp_dir(), 'tramos');
        file_put_contents($csv, "desde,hasta,tipo,accesible\nN50,N99,vereda,1\n");

        $this->assertSame(1, $this->importar($geojson, $csv));
        $output = Artisan::output();
        $this->assertStringContainsString("el edificio 'XYZ' no existe", $output);
        $this->assertStringContainsString("el nodo 'N99' no existe", $output);
        $this->assertSame(0, Node::where('code', 'N50')->count());
        $this->assertSame(13, Edge::count());
    }

    public function test_reune_errores_de_sintaxis_geojson_y_csv(): void
    {
        $geojson = tempnam(sys_get_temp_dir(), 'nodos');
        file_put_contents($geojson, '{"type":"FeatureCollection"');

        $csv = tempnam(sys_get_temp_dir(), 'tramos');
        file_put_contents($csv, "a,b,c,d\nN01,N02,vereda,1\n");

        $this->assertSame(1, $this->importar($geojson, $csv));
        $output = Artisan::output();
        $this->assertStringContainsString('GeoJSON de nodos no es válido', $output);
        $this->assertStringContainsString('El CSV debe comenzar con el encabezado', $output);
    }
}
