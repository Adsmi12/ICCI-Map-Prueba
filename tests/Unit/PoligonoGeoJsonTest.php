<?php

namespace Tests\Unit;

use App\Support\PoligonoGeoJson;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PoligonoGeoJsonTest extends TestCase
{
    /** Cuadrado en formato GeoJSON ([lng, lat]) con el vértice de cierre repetido. */
    private function anillo(): array
    {
        return [
            [-70.29862, -18.48910], [-70.29842, -18.48910],
            [-70.29842, -18.48935], [-70.29862, -18.48935],
            [-70.29862, -18.48910],
        ];
    }

    private function polygon(?array $anillo = null): array
    {
        return ['type' => 'Polygon', 'coordinates' => [$anillo ?? $this->anillo()]];
    }

    public function test_convierte_lnglat_a_latlng_y_quita_el_vertice_de_cierre(): void
    {
        $v = PoligonoGeoJson::desdeTexto(json_encode($this->polygon()));

        $this->assertCount(4, $v);
        $this->assertSame([-18.48910, -70.29862], $v[0]);
        $this->assertSame([-18.48935, -70.29862], $v[3]);
    }

    public function test_acepta_feature_y_featurecollection_de_geojson_io(): void
    {
        $feature = ['type' => 'Feature', 'properties' => [], 'geometry' => $this->polygon()];
        $coleccion = ['type' => 'FeatureCollection', 'features' => [$feature]];

        $this->assertCount(4, PoligonoGeoJson::desdeTexto(json_encode($feature)));
        $this->assertCount(4, PoligonoGeoJson::desdeTexto(json_encode($coleccion)));
    }

    public function test_tolera_espacios_y_saltos_de_linea_alrededor(): void
    {
        $this->assertCount(4, PoligonoGeoJson::desdeTexto("  \n".json_encode($this->polygon())."\n "));
    }

    public function test_ignora_los_huecos_y_usa_el_contorno_exterior(): void
    {
        $hueco = [[-70.29855, -18.48920], [-70.29850, -18.48920], [-70.29850, -18.48925], [-70.29855, -18.48920]];
        $datos = ['type' => 'Polygon', 'coordinates' => [$this->anillo(), $hueco]];

        $this->assertCount(4, PoligonoGeoJson::desdeTexto(json_encode($datos)));
    }

    public function test_rechaza_json_mal_formado(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('JSON mal formado');

        PoligonoGeoJson::desdeTexto('{"type": "Polygon", ');
    }

    public function test_rechaza_multipolygon_y_otras_geometrias(): void
    {
        foreach ([['type' => 'MultiPolygon', 'coordinates' => []], ['type' => 'Point', 'coordinates' => [0, 0]]] as $geo) {
            try {
                PoligonoGeoJson::desdeTexto(json_encode($geo));
                $this->fail('Debió lanzar InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_rechaza_una_coleccion_con_mas_de_un_poligono(): void
    {
        $f = ['type' => 'Feature', 'properties' => [], 'geometry' => $this->polygon()];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('exactamente un polígono (trae 2)');

        PoligonoGeoJson::desdeTexto(json_encode(['type' => 'FeatureCollection', 'features' => [$f, $f]]));
    }

    public function test_exige_al_menos_tres_vertices_distintos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('al menos 3 vértices');

        PoligonoGeoJson::desdeTexto(json_encode($this->polygon([[-70.29, -18.48], [-70.28, -18.48], [-70.29, -18.48]])));
    }

    public function test_rechaza_coordenadas_fuera_de_rango_y_vertices_no_numericos(): void
    {
        foreach ([[[-70.29, -180.0], [-70.28, -18.4], [-70.28, -18.5]], [['a', 'b'], [1, 2], [3, 4]]] as $anillo) {
            try {
                PoligonoGeoJson::desdeTexto(json_encode($this->polygon($anillo)));
                $this->fail('Debió lanzar InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Vértice 1', $e->getMessage());
            }
        }
    }

    public function test_rechaza_un_anillo_exterior_que_no_cierra(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('debe cerrar repitiendo el primer vértice');

        PoligonoGeoJson::desdeTexto(json_encode($this->polygon([
            [-70.29, -18.48],
            [-70.28, -18.48],
            [-70.28, -18.47],
            [-70.29, -18.47],
        ])));
    }

    public function test_rechaza_un_contorno_que_se_cruza_a_si_mismo(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('no puede cruzarse a sí mismo');

        PoligonoGeoJson::desdeTexto(json_encode($this->polygon([
            [0, 0],
            [2, 2],
            [0, 2],
            [1, 0],
            [0, 0],
        ])));
    }

    public function test_rechaza_poligonos_sin_area(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('debe encerrar un área');

        PoligonoGeoJson::desdeTexto(json_encode($this->polygon([
            [0, 0],
            [1, 1],
            [2, 2],
            [0, 0],
        ])));
    }

    public function test_atrapa_lat_y_lng_invertidas_con_los_limites_del_campus(): void
    {
        $limites = ['lat' => [-18.60, -18.40], 'lng' => [-70.40, -70.20]];
        $invertido = array_map(fn (array $p): array => [$p[1], $p[0]], $this->anillo());

        $this->assertCount(4, PoligonoGeoJson::desdeTexto(json_encode($this->polygon()), $limites));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fuera del campus');

        PoligonoGeoJson::desdeTexto(json_encode($this->polygon($invertido)), $limites);
    }

    public function test_calcula_el_centro(): void
    {
        [$lat, $lng] = PoligonoGeoJson::centro(PoligonoGeoJson::desdeTexto(json_encode($this->polygon())));

        $this->assertEqualsWithDelta(-18.489225, $lat, 1e-9);
        $this->assertEqualsWithDelta(-70.29852, $lng, 1e-9);
    }

    public function test_ida_y_vuelta_conserva_el_poligono(): void
    {
        $vertices = PoligonoGeoJson::desdeTexto(json_encode($this->polygon()));

        $this->assertSame($vertices, PoligonoGeoJson::desdeTexto(PoligonoGeoJson::aTexto($vertices)));
    }
}
