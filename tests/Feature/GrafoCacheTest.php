<?php

namespace Tests\Feature;

use App\Models\Edge;
use App\Models\Node;
use App\Services\Routing\GraphLoader;
use App\Services\Routing\RouteService;
use App\Services\Routing\RutaException;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Backend de la "demo estrella": desactivar un tramo cambia la ruta sin
 * reiniciar nada. Requiere base de datos (RefreshDatabase).
 */
class GrafoCacheTest extends TestCase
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

    /** Traduce IDs de nodos a sus códigos (N01, N02...) respetando el orden. */
    private function codigos(array $ids): array
    {
        $mapa = Node::whereIn('id', $ids)->pluck('code', 'id')->all();

        return array_map(fn (int $id): string => $mapa[$id], $ids);
    }

    /** El tramo entre dos nodos, sin importar el sentido en que se guardó. */
    private function tramo(string $a, string $b): Edge
    {
        [$x, $y] = [$this->id($a), $this->id($b)];

        return Edge::where(fn ($q) => $q->where('node_a_id', $x)->where('node_b_id', $y))
            ->orWhere(fn ($q) => $q->where('node_a_id', $y)->where('node_b_id', $x))
            ->firstOrFail();
    }

    public function test_la_ruta_al_dici_usa_el_camino_norte_por_ser_mas_corto(): void
    {
        $ruta = app(RouteService::class)->calcular($this->id('N01'), $this->id('N04'));

        $this->assertSame(['N01', 'N02', 'N03', 'N04'], $this->codigos($ruta->nodos));
    }

    public function test_desactivar_un_tramo_cambia_el_desvio_sin_reiniciar(): void
    {
        $servicio = app(RouteService::class);
        $antes = $servicio->calcular($this->id('N01'), $this->id('N04'));
        $this->assertContains('N03', $this->codigos($antes->nodos));

        // Método de modelo: dispara el observer que limpia la caché.
        $this->tramo('N03', 'N04')->update(['is_active' => false]);

        $despues = $servicio->calcular($this->id('N01'), $this->id('N04'));

        $this->assertSame(['N01', 'N02', 'N05', 'N06', 'N04'], $this->codigos($despues->nodos));
    }

    public function test_el_grafo_queda_en_cache_y_el_observer_lo_invalida(): void
    {
        app(GraphLoader::class)->cargar();
        $this->assertTrue(Cache::has(GraphLoader::CACHE_KEY));

        Edge::firstOrFail()->update(['is_active' => false]);

        $this->assertFalse(Cache::has(GraphLoader::CACHE_KEY));
    }

    public function test_un_nodo_inactivo_deja_de_ser_transitable(): void
    {
        Node::where('code', 'N03')->firstOrFail()->update(['is_active' => false]);

        $ruta = app(RouteService::class)->calcular($this->id('N01'), $this->id('N04'));

        $this->assertNotContains('N03', $this->codigos($ruta->nodos));
    }

    public function test_si_el_cierre_aisla_el_destino_no_hay_ruta(): void
    {
        $this->tramo('N03', 'N04')->update(['is_active' => false]);
        $this->tramo('N06', 'N04')->update(['is_active' => false]);

        $this->expectException(RutaException::class);

        app(RouteService::class)->calcular($this->id('N01'), $this->id('N04'));
    }

    public function test_a_la_biblioteca_por_defecto_sube_la_escalera_exterior(): void
    {
        $ruta = app(RouteService::class)->calcular($this->id('N01'), $this->id('N10'));

        $this->assertSame(['N01', 'N02', 'N07', 'N08', 'N09', 'N10'], $this->codigos($ruta->nodos));
    }

    public function test_sin_escaleras_la_ruta_a_la_biblioteca_usa_la_rampa(): void
    {
        $ruta = app(RouteService::class)->calcular($this->id('N01'), $this->id('N10'), true);

        $this->assertSame(['N01', 'N02', 'N07', 'N11', 'N12', 'N10'], $this->codigos($ruta->nodos));
    }
}
