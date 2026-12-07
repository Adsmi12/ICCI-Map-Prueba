<?php

namespace Tests\Unit;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_haversine_entre_el_mismo_punto_es_cero(): void
    {
        $this->assertEqualsWithDelta(0.0, Geo::haversine(-18.4894, -70.2990, -18.4894, -70.2990), 0.001);
    }

    public function test_haversine_un_grado_de_latitud_son_unos_111_km(): void
    {
        $metros = Geo::haversine(0.0, 0.0, 1.0, 0.0);

        $this->assertEqualsWithDelta(111195, $metros, 100);
    }

    public function test_punto_dentro_y_fuera_de_un_poligono(): void
    {
        // Cuadrado [lat, lng] de 0.001° de lado.
        $poligono = [[0.0, 0.0], [0.0, 0.001], [0.001, 0.001], [0.001, 0.0]];

        $this->assertTrue(Geo::puntoEnPoligono(0.0005, 0.0005, $poligono));
        $this->assertFalse(Geo::puntoEnPoligono(0.002, 0.0005, $poligono));
        $this->assertFalse(Geo::puntoEnPoligono(0.0005, -0.001, $poligono));
    }

    public function test_convierte_anillo_geojson_de_lnglat_a_latlng(): void
    {
        $anillo = [[-70.2990, -18.4894], [-70.2980, -18.4890]];

        $this->assertSame(
            [[-18.4894, -70.2990], [-18.4890, -70.2980]],
            Geo::anilloGeoJsonALatLng($anillo)
        );
    }
}
