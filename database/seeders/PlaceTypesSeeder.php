<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tipos de lugar: definen el color y el ícono de cada edificio y sala en el
 * mapa (HU-01 CA1). Idempotente: se puede ejecutar varias veces.
 *
 * scope = 'building' para edificios, 'room' para salas y oficinas.
 * Para agregarlos al seed general: $this->call(PlaceTypesSeeder::class);
 * desde DatabaseSeeder.
 */
class PlaceTypesSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            // slug => [nombre, ámbito, color, ícono]
            'edificio-academico' => ['Edificio académico', 'building', '#2563eb', 'building'],
            'biblioteca' => ['Biblioteca', 'building', '#9333ea', 'book-open'],
            'aulario' => ['Aulario', 'building', '#ea580c', 'school'],
            'laboratorios' => ['Laboratorios', 'building', '#0891b2', 'flask-conical'],
            'administrativo' => ['Administrativo', 'building', '#64748b', 'briefcase'],
            'sala' => ['Sala', 'room', '#16a34a', 'door-open'],
            'oficina' => ['Oficina', 'room', '#16a34a', 'briefcase'],
            'laboratorio' => ['Laboratorio', 'room', '#0891b2', 'flask-conical'],
            'aula' => ['Aula', 'room', '#ea580c', 'school'],
        ];

        $ahora = now();

        foreach ($tipos as $slug => [$nombre, $ambito, $color, $icono]) {
            DB::table('place_types')->updateOrInsert(['slug' => $slug], [
                'name' => $nombre,
                'scope' => $ambito,
                'color' => $color,
                'icon' => $icono,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }
}
