<?php

namespace App\Services\Ubicacion;

/**
 * Resultado de convertir una lectura de GPS en un punto del grafo.
 */
final class UbicacionResuelta
{
    public const FUERA_DEL_CAMPUS = 'FUERA_DEL_CAMPUS';
    public const DENTRO_DE_EDIFICIO = 'DENTRO_DE_EDIFICIO';
    public const PRECISION_BAJA = 'PRECISION_BAJA';
    public const LECTURA_DESCARTADA = 'LECTURA_DESCARTADA';

    /**
     * @param  array<string, mixed>|null  $nodo      {id, codigo, nombre}
     * @param  array<string, mixed>|null  $edificio  {id, nombre} si el punto cae dentro de uno con interior
     */
    public function __construct(
        public readonly ?array $nodo,
        public readonly ?float $distanciaM,
        public readonly bool $fueraCampus,
        public readonly bool $requiereConfirmacion,
        public readonly ?array $edificio,
        public readonly bool $descartada,
        public readonly ?string $motivo,
    ) {
    }

    /** Lectura con precisión peor que el umbral: no se usa. */
    public static function descartada(): self
    {
        return new self(null, null, false, false, null, true, self::LECTURA_DESCARTADA);
    }

    public function toArray(): array
    {
        return [
            'nodo' => $this->nodo,
            'distancia_m' => $this->distanciaM !== null ? round($this->distanciaM, 1) : null,
            'fuera_campus' => $this->fueraCampus,
            'requiere_confirmacion' => $this->requiereConfirmacion,
            'edificio' => $this->edificio,
            'descartada' => $this->descartada,
            'motivo' => $this->motivo,
        ];
    }
}
