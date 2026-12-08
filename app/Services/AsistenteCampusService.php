<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AsistenteCampusService
{
    public function procesarConsulta(string $mensajeUsuario, ?array $ubicacionUsuario = null): array
    {
        $modoBasico = false;
        $avisoSistema = null;
        $analisis = null;

        // Criterio 7: Consultar servicio PLN con timeout estricto de 3 segundos
        try {
            $plnUrl = config('services.pln.url');
            if (!empty($plnUrl)) {
                $response = Http::timeout(3)->post($plnUrl, [
                    'texto' => $mensajeUsuario,
                ]);

                if ($response->successful()) {
                    $analisis = $response->json();
                } else {
                    $modoBasico = true;
                }
            } else {
                $modoBasico = true;
            }
        } catch (\Throwable $e) {
            // Si tarda > 3s o falla la conexión, cae a modo básico por palabras clave
            $modoBasico = true;
        }

        if ($modoBasico || !is_array($analisis)) {
            $analisis = $this->clasificarPorPalabrasClave($mensajeUsuario);
            $avisoSistema = 'El servicio de PLN no respondió en 3 s; operando en modo básico por palabras clave.';
        }

        $respuesta = $this->ejecutarIntencion($analisis, $ubicacionUsuario);

        if ($avisoSistema) {
            $respuesta['aviso_sistema'] = $avisoSistema;
        }

        return $respuesta;
    }

    /**
     * Modo básico por palabras clave (normaliza tildes y mayúsculas)
     */
    private function clasificarPorPalabrasClave(string $texto): array
    {
        $limpio = Str::lower(Str::ascii(trim($texto)));

        $stopwords = [
            'donde', 'esta', 'estan', 'queda', 'quedan', 'ubicacion', 'de', 'la', 'el', 'los', 'las',
            'un', 'una', 'a', 'que', 'hora', 'atiende', 'atienden', 'abre', 'abren', 'cierra', 'cierran',
            'horario', 'horarios', 'abierto', 'cerrado', 'llevame', 'como', 'llego', 'llegar', 'ir',
            'ruta', 'hacia', 'al', 'del', 'hay', 'disponible', 'disponibilidad', 'cupo', 'libre',
            'ocupado', 'en', 'por', 'favor', 'quiero', 'saber'
        ];

        $sinSignos = preg_replace('/[^\w\s]/u', '', $limpio);
        $palabras = preg_split('/\s+/', $sinSignos, -1, PREG_SPLIT_NO_EMPTY);
        $filtradas = array_values(array_diff($palabras, $stopwords));
        $termino = trim(implode(' ', $filtradas));

        if (Str::contains($limpio, ['llevame', 'como llego', 'como llegar', 'ruta', 'ir a', 'ir al', 'camino'])) {
            $intencion = 'ruta';
        } elseif (Str::contains($limpio, ['disponible', 'disponibilidad', 'cupo', 'libre', 'ocupado'])) {
            $intencion = 'disponibilidad';
        } elseif (Str::contains($limpio, ['hora', 'horario', 'atiende', 'abre', 'cierra', 'abierto'])) {
            $intencion = 'horario';
        } elseif (Str::contains($limpio, ['donde', 'queda', 'ubicacion', 'piso', 'edificio', 'sala', 'lab', 'jefatura', 'biblioteca'])) {
            $intencion = 'ubicacion';
        } else {
            $intencion = 'fuera_de_contexto';
        }

        return [
            'intencion' => $intencion,
            'lugar' => $termino,
        ];
    }

    private function ejecutarIntencion(array $analisis, ?array $ubicacionUsuario): array
    {
        $intencion = $analisis['intencion'] ?? 'fuera_de_contexto';
        $termino = trim($analisis['lugar'] ?? '');

        // Criterio 4: Consulta ajena al campus
        if ($intencion === 'fuera_de_contexto' || $termino === '') {
            return [
                'tipo' => 'texto',
                'mensaje' => 'Solo puedo ayudarte con el campus.',
            ];
        }

        // Historia 19: Consulta directa en BD para reconocer cambios sin reiniciar servicios
        $coincidencias = $this->buscarLugares($termino);

        if ($coincidencias->isEmpty()) {
            return [
                'tipo' => 'texto',
                'mensaje' => 'Solo puedo ayudarte con el campus.',
            ];
        }

        // Criterio 5: Consulta ambigua -> ofrecer opciones para elegir
        if ($coincidencias->count() > 1) {
            return [
                'tipo' => 'ambiguedad',
                'mensaje' => 'Encontré varios lugares que coinciden con "' . e($termino) . '". ¿A cuál te refieres?',
                'opciones' => $coincidencias->map(fn ($item) => [
                    'id' => $item['id'],
                    'tipo_lugar' => $item['tipo_lugar'],
                    'nombre' => $item['nombre'],
                    'detalle' => $item['detalle'],
                    'consulta_sugerida' => $this->construirConsultaDesambiguada($intencion, $item['nombre']),
                ])->values()->all(),
            ];
        }

        $lugar = $coincidencias->first();

        // Criterio 6: Pregunta de disponibilidad
        if ($intencion === 'disponibilidad') {
            return [
                'tipo' => 'disponibilidad',
                'mensaje' => "No hay datos de disponibilidad en tiempo real para {$lugar['nombre']}, pero su horario de atención es: {$lugar['horario_texto']}.",
                'lugar' => $lugar,
            ];
        }

        // Criterio 2: Consulta de horario y estado actual
        if ($intencion === 'horario') {
            return [
                'tipo' => 'horario',
                'mensaje' => "{$lugar['nombre']} atiende en el siguiente horario: {$lugar['horario_texto']}. Estado actual: {$lugar['estado_actual']}.",
                'lugar' => $lugar,
            ];
        }

        // Criterio 3: Calcular y dibujar ruta ("Llévame al lab 2")
        if ($intencion === 'ruta') {
            return [
                'tipo' => 'ruta',
                'mensaje' => "Calculando ruta hacia {$lugar['nombre']} ({$lugar['detalle']})...",
                'accion' => [
                    'nombre' => 'trazar_ruta',
                    'destino_id' => $lugar['id'],
                    'destino_tipo' => $lugar['tipo_lugar'],
                    'destino_nodo_id' => $lugar['nodo_id'],
                    'origen' => $ubicacionUsuario,
                ],
                'lugar' => $lugar,
            ];
        }

        // Criterio 1: Ubicación ("¿Dónde está jefatura?") -> edificio, piso, horario y centrar mapa
        return [
            'tipo' => 'ubicacion',
            'mensaje' => "{$lugar['nombre']} está en {$lugar['detalle']}. Horario: {$lugar['horario_texto']}.",
            'accion' => [
                'nombre' => 'centrar_mapa',
                'lugar_id' => $lugar['id'],
                'tipo_lugar' => $lugar['tipo_lugar'],
                'edificio_id' => $lugar['edificio_id'],
                'piso_id' => $lugar['piso_id'],
                'nodo_id' => $lugar['nodo_id'],
            ],
            'lugar' => $lugar,
        ];
    }

    private function buscarLugares(string $termino): Collection
    {
        $resultados = collect();

        // 1. Buscar en Rooms (salas, laboratorios, oficinas como Jefatura)
        $colNombreRoom = $this->columnaNombre('rooms');
        $rooms = Room::where($colNombreRoom, 'LIKE', "%{$termino}%")->get();

        foreach ($rooms as $room) {
            $floor = isset($room->floor_id) ? Floor::find($room->floor_id) : null;
            $building = ($floor && isset($floor->building_id)) ? Building::find($floor->building_id) : null;

            $nombreEdificio = $this->valorNombre($building) ?? 'Edificio sin asignar';
            $nombrePiso = $this->valorPiso($floor);
            $horarios = $this->obtenerHorarios($room, 'room');
            [$horarioTexto, $estado] = $this->formatearHorario($horarios);

            $resultados->push([
                'id' => $room->id,
                'tipo_lugar' => 'room',
                'nombre' => $this->valorNombre($room),
                'detalle' => "{$nombreEdificio}, {$nombrePiso}",
                'edificio_id' => $building?->id,
                'piso_id' => $floor?->id,
                'nodo_id' => $room->node_id ?? $building?->entrance_node_id ?? null,
                'horario_texto' => $horarioTexto,
                'estado_actual' => $estado,
            ]);
        }

        // 2. Buscar en Buildings (edificios como Biblioteca, DICI)
        $colNombreBuilding = $this->columnaNombre('buildings');
        $buildings = Building::where($colNombreBuilding, 'LIKE', "%{$termino}%")->get();

        foreach ($buildings as $building) {
            $horarios = $this->obtenerHorarios($building, 'building');
            [$horarioTexto, $estado] = $this->formatearHorario($horarios);

            $resultados->push([
                'id' => $building->id,
                'tipo_lugar' => 'building',
                'nombre' => $this->valorNombre($building),
                'detalle' => 'Edificio del campus',
                'edificio_id' => $building->id,
                'piso_id' => null,
                'nodo_id' => $building->entrance_node_id ?? null,
                'horario_texto' => $horarioTexto,
                'estado_actual' => $estado,
            ]);
        }

        return $resultados;
    }

    private function obtenerHorarios($modelo, string $tipo): Collection
    {
        if (method_exists($modelo, 'schedules')) {
            return $modelo->schedules()->get();
        }

        $query = Schedule::query();
        if (Schema::hasColumn('schedules', 'schedulable_id') && Schema::hasColumn('schedules', 'schedulable_type')) {
            return $query->where('schedulable_id', $modelo->id)
                ->where('schedulable_type', get_class($modelo))
                ->get();
        }

        $fk = $tipo === 'room' ? 'room_id' : 'building_id';
        if (Schema::hasColumn('schedules', $fk)) {
            return $query->where($fk, $modelo->id)->get();
        }

        return collect();
    }

    private function formatearHorario(Collection $horarios): array
    {
        if ($horarios->isEmpty()) {
            return ['Sin horario registrado', 'Sin información'];
        }

        $ahora = Carbon::now('America/Santiago');
        $diaActual = $ahora->dayOfWeekIso; // 1 = Lunes ... 7 = Domingo
        $horaActual = $ahora->format('H:i:s');

        $diasNombres = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
        $abiertoAhora = false;
        $bloquesTexto = [];

        foreach ($horarios as $h) {
            $dia = (int) ($h->day_of_week ?? $h->dia_semana ?? $h->day ?? 0);
            $inicio = $h->start_time ?? $h->hora_inicio ?? '00:00:00';
            $fin = $h->end_time ?? $h->hora_fin ?? '00:00:00';

            $etiquetaDia = $diasNombres[$dia] ?? "Día {$dia}";
            $bloquesTexto[] = "{$etiquetaDia} " . substr($inicio, 0, 5) . '-' . substr($fin, 0, 5);

            if ($dia === $diaActual && $horaActual >= $inicio && $horaActual <= $fin) {
                $abiertoAhora = true;
            }
        }

        return [
            implode(', ', $bloquesTexto),
            $abiertoAhora ? 'Abierto' : 'Cerrado',
        ];
    }

    private function columnaNombre(string $tabla): string
    {
        return Schema::hasColumn($tabla, 'name') ? 'name' : 'nombre';
    }

    private function valorNombre($modelo): ?string
    {
        if (!$modelo) {
            return null;
        }
        return $modelo->name ?? $modelo->nombre ?? null;
    }

    private function valorPiso($floor): string
    {
        if (!$floor) {
            return 'Piso sin asignar';
        }
        if (isset($floor->name) || isset($floor->nombre)) {
            return $floor->name ?? $floor->nombre;
        }
        if (isset($floor->number) || isset($floor->numero)) {
            $num = $floor->number ?? $floor->numero;
            return "Piso {$num}";
        }
        return "Piso #{$floor->id}";
    }

    private function construirConsultaDesambiguada(string $intencion, string $nombreExacto): string
    {
        return match ($intencion) {
            'ruta' => "Llévame a {$nombreExacto}",
            'horario' => "¿A qué hora atiende {$nombreExacto}?",
            'disponibilidad' => "¿Hay disponibilidad en {$nombreExacto}?",
            default => "¿Dónde está {$nombreExacto}?",
        };
    }
}