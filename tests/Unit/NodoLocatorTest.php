<?php

namespace Tests\Unit;

use App\Services\Routing\GraphLoader;
use App\Services\Routing\Grafo;
use App\Services\Ubicacion\NodoLocator;
use App\Services\Ubicacion\UbicacionResuelta;
use Tests\TestCase;

/**
 * Pruebas de HU-04 sobre un grafo en memoria (sin base de datos).
 * Un grado de latitud ~ 111 km, así que 0.0001° ~ 11 m.
 *
 *   1 (0,0)   2 (0.001,0)   3 puerta (0.002,0.001)  [edificio 7 a su este]   4 (0.002,0.0014)
 */
class NodoLocatorTest extends TestCase
{
    private NodoLocator $locator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->locator = new NodoLocator(new GraphLoader());
    }

    private function nodo(int $id, float $lat, float $lng): array
    {
        return ['id' => $id, 'codigo' => "N$id", 'lat' => $lat, 'lng' => $lng, 'etiqueta' => "Nodo $id"];
    }

    private function grafo(): Grafo
    {
        return new Grafo([
            1 => $this->nodo(1, 0.0000, 0.0000),  // entrada del campus
            2 => $this->nodo(2, 0.0010, 0.0000),  // ~111 m al norte
            3 => $this->nodo(3, 0.0020, 0.0010),  // puerta del edificio 7 (borde oeste)
            4 => $this->nodo(4, 0.0020, 0.0014),  // vereda al otro lado del edificio
        ], []);
    }

    /** Edificio cuadrado de lng 0.0011 a 0.0013, con su entrada en el nodo 3. */
    private function edificios(?int $entrada = 3): array
    {
        return [[
            'id' => 7, 'name' => 'DICI', 'entrance_node_id' => $entrada,
            'polygon' => [[0.0019, 0.0011], [0.0019, 0.0013], [0.0021, 0.0013], [0.0021, 0.0011]],
        ]];
    }

    public function test_en_el_exterior_resuelve_al_nodo_mas_cercano(): void
    {
        $r = $this->locator->resolverEn($this->grafo(), $this->edificios(), 0.00005, 0.0, 8.0);

        $this->assertSame(1, $r->nodo['id']);
        $this->assertFalse($r->fueraCampus);
        $this->assertFalse($r->requiereConfirmacion);
        $this->assertNull($r->edificio);
        $this->assertNull($r->motivo);
    }

    public function test_dentro_de_un_edificio_el_origen_es_su_entrada_aunque_haya_un_nodo_mas_cerca(): void
    {
        // Punto dentro del edificio, más cerca del nodo 4 (16 m) que de la puerta (27 m).
        $r = $this->locator->resolverEn($this->grafo(), $this->edificios(), 0.0020, 0.00125, 10.0);

        $this->assertSame(3, $r->nodo['id']);
        $this->assertSame(7, $r->edificio['id']);
        $this->assertSame('DICI', $r->edificio['nombre']);
        $this->assertSame(UbicacionResuelta::DENTRO_DE_EDIFICIO, $r->motivo);
        $this->assertFalse($r->requiereConfirmacion); // ya no se pide piso: el interior es un plano
    }

    public function test_un_edificio_sin_entrada_en_el_grafo_se_trata_como_exterior(): void
    {
        $r = $this->locator->resolverEn($this->grafo(), $this->edificios(null), 0.0020, 0.00125);

        $this->assertSame(4, $r->nodo['id']);
        $this->assertNull($r->edificio);
    }

    public function test_lejos_del_campus_no_devuelve_nodo(): void
    {
        $r = $this->locator->resolverEn($this->grafo(), $this->edificios(), 1.0, 1.0);

        $this->assertTrue($r->fueraCampus);
        $this->assertNull($r->nodo);
        $this->assertSame(UbicacionResuelta::FUERA_DEL_CAMPUS, $r->motivo);
    }

    public function test_precision_peor_que_30_m_avisa_que_puede_no_ser_exacto(): void
    {
        $r = $this->locator->resolverEn($this->grafo(), [], 0.00005, 0.0, 40.0);

        $this->assertSame(1, $r->nodo['id']);
        $this->assertTrue($r->requiereConfirmacion);
        $this->assertSame(UbicacionResuelta::PRECISION_BAJA, $r->motivo);
    }

    public function test_precision_peor_que_50_m_descarta_la_lectura(): void
    {
        $r = $this->locator->resolverEn($this->grafo(), [], 0.0, 0.0, 60.0);

        $this->assertTrue($r->descartada);
        $this->assertNull($r->nodo);
        $this->assertSame(UbicacionResuelta::LECTURA_DESCARTADA, $r->motivo);
    }

    public function test_la_respuesta_cumple_el_contrato(): void
    {
        $datos = $this->locator->resolverEn($this->grafo(), [], 0.0, 0.0)->toArray();

        $this->assertEqualsCanonicalizing(
            ['nodo', 'distancia_m', 'fuera_campus', 'requiere_confirmacion', 'edificio', 'descartada', 'motivo'],
            array_keys($datos)
        );
        $this->assertEqualsCanonicalizing(['id', 'codigo', 'nombre'], array_keys($datos['nodo']));
    }
}
