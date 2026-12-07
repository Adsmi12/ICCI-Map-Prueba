<?php

namespace Database\Seeders;

use App\Services\Campus\CampusImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de ejemplo para desarrollar y probar rutas sin esperar el GeoJSON real.
 *
 * Crea dos edificios (DICI con 2 pisos y una oficina, y la Biblioteca) y un
 * grafo EXTERIOR de 12 nodos cargado con el MISMO importador que se usará con
 * los datos reales (database/data/ejemplo/). Las coordenadas son ficticias.
 *
 *            N03 ── N04 (entrada DICI)
 *           /          \
 *   N01 ─ N02            ·
 *           \          /
 *            N05 ── N06
 *
 *   N02 ── N07 ── N08 ══escalera══ N09 ── N10 (entrada Biblioteca)
 *            \                              /
 *             N11 ──────rampa────── N12 ───┘
 *
 * Hay dos caminos al DICI (norte y sur) para probar desvíos, y dos a la
 * Biblioteca (escalera exterior o rampa) para probar "sin escaleras".
 * Es idempotente: se puede ejecutar varias veces.
 */
class GrafoJugueteSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        $tipoAcademico = $this->tipoLugar('edificio-academico', 'Edificio académico', 'building', '#2563eb');
        $tipoBiblioteca = $this->tipoLugar('biblioteca', 'Biblioteca', 'building', '#9333ea');
        $tipoOficina = $this->tipoLugar('oficina', 'Oficina', 'room', '#16a34a');

        // Contornos como [lat, lng]. Cada puerta (N04, N10) queda justo afuera
        // del borde oeste de su edificio.
        $this->edificio('DICI', 'dici', 'Departamento de Ingeniería en Computación e Informática', $tipoAcademico, [
            [-18.48910, -70.29858], [-18.48910, -70.29838],
            [-18.48935, -70.29838], [-18.48935, -70.29858],
        ], true, 'full', $ahora);
        $this->edificio('BIB', 'biblioteca', 'Biblioteca', $tipoBiblioteca, [
            [-18.48930, -70.29818], [-18.48930, -70.29800],
            [-18.48950, -70.29800], [-18.48950, -70.29818],
        ], false, 'basic', $ahora);

        $dici = DB::table('buildings')->where('code', 'DICI')->value('id');
        foreach ([1 => 'Piso 1', 2 => 'Piso 2'] as $numero => $nombre) {
            DB::table('floors')->updateOrInsert(
                ['building_id' => $dici, 'number' => $numero],
                ['name' => $nombre, 'created_at' => $ahora, 'updated_at' => $ahora]
            );
        }

        // Nodos y tramos con el importador real; también asigna la entrada de cada edificio.
        $importador = app(CampusImporter::class);
        $importador->importar(
            $importador->leerNodos(file_get_contents(database_path('data/ejemplo/nodos.geojson'))),
            $importador->leerTramos(file_get_contents(database_path('data/ejemplo/tramos.csv')))
        );

        // Oficina de ejemplo: se ubica en el plano del piso 2, no en el grafo.
        DB::table('rooms')->updateOrInsert(
            ['floor_id' => DB::table('floors')->where('building_id', $dici)->where('number', 2)->value('id'),
             'name' => 'Jefatura de Carrera ICCI'],
            [
                'place_type_id' => $tipoOficina,
                'description' => 'Oficina de la Jefatura de Carrera (datos de ejemplo).',
                'textual_location' => 'Piso 2, al final del pasillo.',
                'plan_x' => 72.5,
                'plan_y' => 30.0,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]
        );
    }

    private function edificio(string $codigo, string $slug, string $nombre, int $tipo, array $poligono, bool $interior, string $detalle, $ahora): void
    {
        DB::table('buildings')->updateOrInsert(['code' => $codigo], [
            'place_type_id' => $tipo,
            'name' => $nombre,
            'slug' => $slug,
            'description' => "$nombre (datos de ejemplo).",
            'polygon' => json_encode($poligono),
            'center_lat' => array_sum(array_column($poligono, 0)) / count($poligono),
            'center_lng' => array_sum(array_column($poligono, 1)) / count($poligono),
            'has_interior' => $interior,
            'detail_level' => $detalle,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    private function tipoLugar(string $slug, string $nombre, string $ambito, string $color): int
    {
        DB::table('place_types')->updateOrInsert(['slug' => $slug], [
            'name' => $nombre,
            'scope' => $ambito,
            'color' => $color,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('place_types')->where('slug', $slug)->value('id');
    }
}
