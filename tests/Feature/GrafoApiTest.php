<?php

namespace Tests\Feature;

use App\Models\Edge;
use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/grafo: datos para dibujar el grafo y elegir destinos. */
class GrafoApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GrafoJugueteSeeder::class);
    }

    public function test_devuelve_nodos_tramos_edificios_y_salas(): void
    {
        $r = $this->getJson('/api/grafo')->assertOk()->assertJsonPath('ok', true);

        $this->assertCount(12, $r->json('data.nodos'));
        $this->assertCount(13, $r->json('data.tramos'));
        $this->assertCount(2, $r->json('data.edificios'));
        $this->assertCount(1, $r->json('data.salas'));
        $this->assertEqualsCanonicalizing(
            ['id', 'code', 'name', 'lat', 'lng', 'is_reference'],
            array_keys($r->json('data.nodos.0'))
        );
    }

    public function test_los_edificios_indican_su_nodo_de_entrada(): void
    {
        $edificios = collect($this->getJson('/api/grafo')->json('data.edificios'));

        $this->assertNotNull($edificios->firstWhere('code', 'DICI')['entrance_node_id']);
        $this->assertNotNull($edificios->firstWhere('code', 'BIB')['entrance_node_id']);
    }

    public function test_las_salas_indican_edificio_y_piso(): void
    {
        $sala = $this->getJson('/api/grafo')->json('data.salas.0');

        $this->assertSame('Jefatura de Carrera ICCI', $sala['name']);
        $this->assertSame(2, $sala['piso']);
        $this->assertNotNull($sala['edificio_id']);
    }

    public function test_incluye_los_tramos_inactivos_marcados(): void
    {
        Edge::firstOrFail()->update(['is_active' => false]);

        $tramos = collect($this->getJson('/api/grafo')->json('data.tramos'));

        $this->assertSame(1, $tramos->where('is_active', false)->count());
    }
}
