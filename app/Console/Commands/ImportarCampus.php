<?php

namespace App\Console\Commands;

use App\Services\Campus\CampusImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

class ImportarCampus extends Command
{
    protected $signature = 'campus:importar
        {--nodos=database/data/nodos.geojson : GeoJSON con los nodos}
        {--tramos=database/data/tramos.csv : CSV con los tramos}';

    protected $description = 'Importa nodos (GeoJSON) y tramos (CSV) del campus. Es repetible: no duplica datos.';

    public function handle(CampusImporter $importador): int
    {
        $nodosArchivo = $this->ruta((string) $this->option('nodos'));
        $tramosArchivo = $this->ruta((string) $this->option('tramos'));

        foreach ([$nodosArchivo, $tramosArchivo] as $archivo) {
            if (! is_file($archivo)) {
                $this->error("No se encontró el archivo: $archivo");

                return self::FAILURE;
            }
        }

        $errores = [];
        $nodos = null;
        $tramos = null;

        try {
            $nodos = $importador->leerNodos(file_get_contents($nodosArchivo));
        } catch (InvalidArgumentException $e) {
            $errores[] = $e->getMessage();
        }

        try {
            $tramos = $importador->leerTramos(file_get_contents($tramosArchivo));
        } catch (InvalidArgumentException $e) {
            $errores[] = $e->getMessage();
        }

        if ($errores !== []) {
            $this->error(implode("\n", $errores));

            return self::FAILURE;
        }

        try {
            $resultado = $importador->importar($nodos, $tramos);
        } catch (RuntimeException|InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Importados {$resultado['nodos']} nodos y {$resultado['tramos']} tramos.");

        return self::SUCCESS;
    }

    /** Acepta rutas absolutas o relativas a la raíz del proyecto. */
    private function ruta(string $ruta): string
    {
        return is_file($ruta) ? $ruta : base_path($ruta);
    }
}
