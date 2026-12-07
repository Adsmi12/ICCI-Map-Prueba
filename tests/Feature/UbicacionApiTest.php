<?php

namespace Tests\Feature;

use Database\Seeders\GrafoJugueteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** HU-04 · POST /api/ubicacion/resolver y lugares para el origen manual. */
class UbicacionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GrafoJugueteSeeder::class);
    }

    private function resolver(array $datos)
    {
        return $this->postJson('/api/ubicacion/resolver', $datos);
    }

    public function test_en_el_exterior_devuelve_el_nodo_mas_cercano(): void
    {
        $this->resolver(['lat' => -18.48940, 'lng' => -70.29899, 'precision' => 8])
            ->assertOk()
            ->assertJsonPath('data.nodo.codigo', 'N01')
            ->assertJsonPath('data.fuera_campus', false)
            ->assertJsonPath('data.requiere_confirmacion', false)
            ->assertJsonPath('data.edificio', null);
    }

    public function test_dentro_del_dici_el_origen_es_su_entrada(): void
    {
        $this->resolver(['lat' => -18.48925, 'lng' => -70.29850, 'precision' => 12])
            ->assertOk()
            ->assertJsonPath('data.nodo.codigo', 'N04')
            ->assertJsonPath('data.edificio.nombre', 'Departamento de Ingeniería en Computación e Informática')
            ->assertJsonPath('data.motivo', 'DENTRO_DE_EDIFICIO')
            ->assertJsonPath('data.requiere_confirmacion', false);
    }

    public function test_dentro_de_la_biblioteca_el_origen_es_su_entrada(): void
    {
        $this->resolver(['lat' => -18.48940, 'lng' => -70.29810])
            ->assertOk()
            ->assertJsonPath('data.nodo.codigo', 'N10')
            ->assertJsonPath('data.edificio.nombre', 'Biblioteca');
    }

    public function test_lejos_del_campus_marca_fuera_y_no_da_nodo(): void
    {
        $this->resolver(['lat' => -18.50, 'lng' => -70.30])
            ->assertOk()
            ->assertJsonPath('data.fuera_campus', true)
            ->assertJsonPath('data.nodo', null);
    }

    public function test_precision_regular_avisa_y_mala_precision_descarta(): void
    {
        $this->resolver(['lat' => -18.48940, 'lng' => -70.29899, 'precision' => 40])
            ->assertOk()
            ->assertJsonPath('data.requiere_confirmacion', true)
            ->assertJsonPath('data.motivo', 'PRECISION_BAJA');

        $this->resolver(['lat' => -18.48940, 'lng' => -70.29899, 'precision' => 80])
            ->assertOk()
            ->assertJsonPath('data.descartada', true);
    }

    public function test_coordenadas_invalidas_responden_422(): void
    {
        $this->resolver(['lat' => 'x', 'lng' => 500])
            ->assertStatus(422)
            ->assertJsonPath('error.codigo', 'VALIDACION');
    }

    public function test_origenes_lista_solo_nodos_de_referencia_con_su_edificio(): void
    {
        $r = $this->getJson('/api/origenes')->assertOk();

        $this->assertSame(
            ['Entrada del campus', 'Puerta Biblioteca', 'Puerta principal DICI'],
            array_column($r->json('data'), 'name')
        );

        $dici = collect($r->json('data'))->firstWhere('name', 'Puerta principal DICI');
        $this->assertSame('Departamento de Ingeniería en Computación e Informática', $dici['edificio']);

        $this->assertNull(collect($r->json('data'))->firstWhere('name', 'Entrada del campus')['edificio']);
    }

    public function test_origenes_filtra_por_nombre(): void
    {
        $r = $this->getJson('/api/origenes?q=biblioteca')->assertOk();

        $this->assertSame(['Puerta Biblioteca'], array_column($r->json('data'), 'name'));
    }
}
