<?php

namespace Tests\Unit;

use App\Services\Routing\GraphLoader;
use App\Services\Routing\Grafo;
use App\Services\Routing\RouteService;
use App\Services\Routing\RutaException;
use Tests\TestCase;

/**
 * Pruebas del algoritmo sobre un grafo exterior en memoria (sin base de datos).
 *
 *   1 ──10m── 2 ═escalera 6m═ 3 ──10m── 4(destino)
 *   1 ──20m── 5 ──rampa 10m── 6 ──20m── 4
 *
 *  Por la escalera: 10 + 6×1.5 + 10 = 29 de costo (26 m reales).
 *  Por la rampa:    20 + 10 + 20    = 50 de costo (50 m reales).
 */
class RouteServiceTest extends TestCase
{
    private RouteService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicio = new RouteService(new GraphLoader());
    }

    private function nodo(int $id, float $lat = 0.0, float $lng = 0.0): array
    {
        return ['id' => $id, 'codigo' => "N$id", 'lat' => $lat, 'lng' => $lng, 'etiqueta' => "Nodo $id"];
    }

    private function tramo(int $id, int $desde, int $hasta, string $tipo, float $m, bool $accesible = true): array
    {
        return [
            'id' => $id, 'desde_id' => $desde, 'hasta_id' => $hasta,
            'tipo' => $tipo, 'distancia_m' => $m, 'accesible' => $accesible,
        ];
    }

    private function grafo(bool $conRampa = true): Grafo
    {
        $nodos = [];
        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $nodos[$i] = $this->nodo($i, $i * 0.0001, $i * 0.0002);
        }

        $tramos = [
            $this->tramo(1, 1, 2, 'vereda', 10),
            $this->tramo(2, 2, 3, 'escalera', 6, false),
            $this->tramo(3, 3, 4, 'vereda', 10),
        ];

        if ($conRampa) {
            $tramos[] = $this->tramo(4, 1, 5, 'vereda', 20);
            $tramos[] = $this->tramo(5, 5, 6, 'rampa', 10);
            $tramos[] = $this->tramo(6, 6, 4, 'vereda', 20);
        }

        return Grafo::desdeTramos($nodos, $tramos);
    }

    public function test_calcula_la_ruta_de_menor_costo(): void
    {
        $r = $this->servicio->calcularEnGrafo($this->grafo(), 1, 4);

        $this->assertSame([1, 2, 3, 4], $r->nodos);
        $this->assertEqualsWithDelta(26.0, $r->distanciaM, 0.001);
        $this->assertSame((int) ceil(26 / 1.3), $r->tiempoS);
        $this->assertSame([1, 2, 3], $r->tramosIds);
    }

    public function test_la_ruta_se_puede_recorrer_en_sentido_inverso(): void
    {
        $r = $this->servicio->calcularEnGrafo($this->grafo(), 4, 1);

        $this->assertSame([4, 3, 2, 1], $r->nodos);
    }

    public function test_devuelve_los_puntos_en_orden_para_dibujar_la_polilinea(): void
    {
        $r = $this->servicio->calcularEnGrafo($this->grafo(), 1, 4);

        $this->assertCount(4, $r->puntos);
        $this->assertSame([0.0001, 0.0002], $r->puntos[0]);
        $this->assertSame([0.0004, 0.0008], $r->puntos[3]);
    }

    public function test_una_escalera_cuesta_mas_que_su_distancia(): void
    {
        // Escalera de 28 m (costo 42) frente a un rodeo de 30 m por vereda: elige el rodeo.
        $nodos = [1 => $this->nodo(1), 2 => $this->nodo(2), 3 => $this->nodo(3)];
        $grafo = Grafo::desdeTramos($nodos, [
            $this->tramo(1, 1, 2, 'escalera', 28, false),
            $this->tramo(2, 1, 3, 'vereda', 15),
            $this->tramo(3, 3, 2, 'vereda', 15),
        ]);

        $this->assertSame([1, 3, 2], $this->servicio->calcularEnGrafo($grafo, 1, 2)->nodos);
    }

    public function test_evitar_escaleras_usa_la_rampa(): void
    {
        $r = $this->servicio->calcularEnGrafo($this->grafo(), 1, 4, evitarEscaleras: true);

        $this->assertSame([1, 5, 6, 4], $r->nodos);
        $this->assertEqualsWithDelta(50.0, $r->distanciaM, 0.001);
    }

    public function test_evitar_escaleras_sin_alternativa_da_sin_ruta(): void
    {
        $this->expectException(RutaException::class);
        $this->expectExceptionMessage('No hay ruta disponible');

        $this->servicio->calcularEnGrafo($this->grafo(conRampa: false), 1, 4, evitarEscaleras: true);
    }

    public function test_sin_ruta_cuando_el_destino_queda_aislado(): void
    {
        $nodos = [1 => $this->nodo(1), 2 => $this->nodo(2), 4 => $this->nodo(4)];
        $grafo = Grafo::desdeTramos($nodos, [$this->tramo(1, 1, 2, 'vereda', 10)]);

        try {
            $this->servicio->calcularEnGrafo($grafo, 1, 4);
            $this->fail('Debió lanzar RutaException');
        } catch (RutaException $e) {
            $this->assertSame(RutaException::SIN_RUTA, $e->codigo());
            $this->assertSame(404, $e->estadoHttp());
        }
    }

    public function test_origen_igual_a_destino_da_ya_estas_aqui(): void
    {
        try {
            $this->servicio->calcularEnGrafo($this->grafo(), 2, 2);
            $this->fail('Debió lanzar RutaException');
        } catch (RutaException $e) {
            $this->assertSame(RutaException::YA_AQUI, $e->codigo());
        }
    }

    public function test_nodo_inexistente_da_error(): void
    {
        try {
            $this->servicio->calcularEnGrafo($this->grafo(), 1, 999);
            $this->fail('Debió lanzar RutaException');
        } catch (RutaException $e) {
            $this->assertSame(RutaException::NODO_INEXISTENTE, $e->codigo());
        }
    }

    public function test_la_respuesta_cumple_el_contrato_de_la_api(): void
    {
        $datos = $this->servicio->calcularEnGrafo($this->grafo(), 1, 4)->toArray();

        $this->assertEqualsCanonicalizing(
            ['distancia_m', 'tiempo_s', 'puntos', 'avisos', 'destino'],
            array_keys($datos)
        );
    }
}
