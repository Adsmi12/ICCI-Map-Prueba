<?php

namespace Tests\Unit;

use App\Services\Campus\CampusImporter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Validación de los archivos de entrada del importador (sin base de datos). */
class CampusImporterParseTest extends TestCase
{
    private function geojson(array $features): string
    {
        return json_encode(['type' => 'FeatureCollection', 'features' => $features]);
    }

    private function punto(string $codigo, float $lng, float $lat, array $extra = []): array
    {
        return [
            'type' => 'Feature',
            'properties' => ['code' => $codigo] + $extra,
            'geometry' => ['type' => 'Point', 'coordinates' => [$lng, $lat]],
        ];
    }

    public function test_lee_nodos_e_invierte_lnglat_a_latlng(): void
    {
        $nodos = (new CampusImporter)->leerNodos($this->geojson([
            $this->punto('N01', -70.2990, -18.4894, ['name' => 'Entrada', 'reference' => true]),
            $this->punto('N04', -70.2986, -18.48925, ['entrance_of' => 'DICI', 'building' => 'ignorado', 'floor' => 2]),
        ]));

        $this->assertCount(2, $nodos);
        $this->assertSame(-18.4894, $nodos[0]['latitude']);
        $this->assertSame(-70.2990, $nodos[0]['longitude']);
        $this->assertTrue($nodos[0]['is_reference']);
        $this->assertNull($nodos[0]['entrance_of']);
        $this->assertSame('DICI', $nodos[1]['entrance_of']);
        $this->assertSame('N04', $nodos[1]['name']); // sin name, usa el código
        $this->assertFalse(array_key_exists('floor', $nodos[1])); // el interior ya no es parte del grafo
    }

    public function test_rechaza_nodos_sin_codigo_o_duplicados(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('falta properties.code');

        (new CampusImporter)->leerNodos($this->geojson([
            ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'Point', 'coordinates' => [0, 0]]],
        ]));
    }

    public function test_informa_todos_los_errores_juntos(): void
    {
        try {
            (new CampusImporter)->leerNodos($this->geojson([
                $this->punto('N01', -70.0, -18.0),
                $this->punto('N01', -70.0, -18.0),                 // duplicado
                $this->punto('N02', -18.0, -70.0 * 10),            // lat fuera de rango
            ]));
            $this->fail('Debió lanzar InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('N01: código duplicado', $e->getMessage());
            $this->assertStringContainsString('N02: coordenadas fuera de rango', $e->getMessage());
        }
    }

    public function test_rechaza_geometrias_que_no_son_puntos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('debe ser un Point');

        (new CampusImporter)->leerNodos($this->geojson([[
            'type' => 'Feature', 'properties' => ['code' => 'E1'],
            'geometry' => ['type' => 'Polygon', 'coordinates' => []],
        ]]));
    }

    public function test_lee_tramos_del_csv(): void
    {
        $tramos = (new CampusImporter)->leerTramos("desde,hasta,tipo,accesible\nN01,N02,vereda,1\nN06,N07,escalera,0\n\n");

        $this->assertSame([
            ['desde' => 'N01', 'hasta' => 'N02', 'tipo' => 'vereda', 'accesible' => true],
            ['desde' => 'N06', 'hasta' => 'N07', 'tipo' => 'escalera', 'accesible' => false],
        ], $tramos);
    }

    public function test_acepta_rampa_pero_ya_no_ascensor(): void
    {
        $this->assertCount(1, (new CampusImporter)->leerTramos("desde,hasta,tipo,accesible\nN01,N02,rampa,1\n"));

        $this->expectException(InvalidArgumentException::class);
        (new CampusImporter)->leerTramos("desde,hasta,tipo,accesible\nN01,N02,ascensor,1\n");
    }

    public function test_acepta_csv_con_bom_y_saltos_de_windows(): void
    {
        $csv = "\xEF\xBB\xBFdesde,hasta,tipo,accesible\r\nN01,N02,pasillo,true\r\n";

        $this->assertCount(1, (new CampusImporter)->leerTramos($csv));
    }

    public function test_rechaza_tipo_invalido_y_encabezado_incorrecto(): void
    {
        try {
            (new CampusImporter)->leerTramos("desde,hasta,tipo,accesible\nN01,N02,camino,1\nN01,N01,vereda,1\n");
            $this->fail('Debió lanzar InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString("tipo 'camino' inválido", $e->getMessage());
            $this->assertStringContainsString('nodos distintos', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        (new CampusImporter)->leerTramos("a,b,c,d\nN01,N02,vereda,1\n");
    }

    public function test_rechaza_geojson_malformado_y_tramos_duplicados(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new CampusImporter)->leerNodos('{"type":"FeatureCollection"');
    }

    public function test_informa_tramos_duplicados_en_ambos_sentidos(): void
    {
        try {
            (new CampusImporter)->leerTramos(
                "desde,hasta,tipo,accesible\nN01,N02,vereda,1\nN02,N01,rampa,1\n"
            );
            $this->fail('Debió lanzar InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString("tramo 'N02-N01' está duplicado", $e->getMessage());
        }
    }
}
