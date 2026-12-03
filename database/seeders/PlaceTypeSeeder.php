<?php

namespace Database\Seeders;

use App\Models\PlaceType;
use Illuminate\Database\Seeder;

class PlaceTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Académico', 'slug' => 'academico', 'scope' => 'building', 'color' => '#2563EB', 'icon' => 'building'],
            ['name' => 'Biblioteca', 'slug' => 'biblioteca', 'scope' => 'building', 'color' => '#7C3AED', 'icon' => 'book'],
            ['name' => 'Servicio', 'slug' => 'servicio-edificio', 'scope' => 'building', 'color' => '#059669', 'icon' => 'bell'],
            ['name' => 'Administrativo', 'slug' => 'administrativo', 'scope' => 'building', 'color' => '#D97706', 'icon' => 'briefcase'],
            ['name' => 'Aulario', 'slug' => 'aulario', 'scope' => 'building', 'color' => '#0891B2', 'icon' => 'school'],
            ['name' => 'Otro edificio', 'slug' => 'otro-edificio', 'scope' => 'building', 'color' => '#6B7280', 'icon' => 'map-pin'],

            ['name' => 'Sala de clases', 'slug' => 'sala-clases', 'scope' => 'room', 'color' => '#2563EB', 'icon' => 'chalkboard'],
            ['name' => 'Laboratorio', 'slug' => 'laboratorio', 'scope' => 'room', 'color' => '#DC2626', 'icon' => 'flask'],
            ['name' => 'Oficina', 'slug' => 'oficina', 'scope' => 'room', 'color' => '#D97706', 'icon' => 'door-open'],
            ['name' => 'Servicio', 'slug' => 'servicio-sala', 'scope' => 'room', 'color' => '#059669', 'icon' => 'bell'],
            ['name' => 'Baño', 'slug' => 'bano', 'scope' => 'room', 'color' => '#0891B2', 'icon' => 'restroom'],
            ['name' => 'Otra sala', 'slug' => 'otra-sala', 'scope' => 'room', 'color' => '#6B7280', 'icon' => 'map-pin'],
        ];

        foreach ($types as $type) {
            PlaceType::updateOrCreate(['slug' => $type['slug']], $type);
        }
    }
}
