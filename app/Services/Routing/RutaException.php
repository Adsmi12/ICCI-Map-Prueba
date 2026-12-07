<?php

namespace App\Services\Routing;

use RuntimeException;

/**
 * Error esperable del cálculo de rutas. El controlador lo traduce al formato
 * {ok, data, error} usando codigo() y el estado HTTP.
 */
class RutaException extends RuntimeException
{
    public const NODO_INEXISTENTE = 'NODO_INEXISTENTE';
    public const YA_AQUI = 'YA_AQUI';
    public const SIN_RUTA = 'SIN_RUTA';
    public const DESTINO_INVALIDO = 'DESTINO_INVALIDO';

    private function __construct(
        private readonly string $codigo,
        string $mensaje,
        private readonly int $estadoHttp,
    ) {
        parent::__construct($mensaje);
    }

    public static function nodoInexistente(): self
    {
        return new self(self::NODO_INEXISTENTE, 'El origen o el destino no existe en el mapa.', 422);
    }

    public static function yaEstaAqui(): self
    {
        return new self(self::YA_AQUI, 'Ya estás aquí.', 200);
    }

    public static function sinRuta(): self
    {
        return new self(self::SIN_RUTA, 'No hay ruta disponible por obras o cierres.', 404);
    }

    public static function destinoInvalido(): self
    {
        return new self(self::DESTINO_INVALIDO, 'El destino no existe o no tiene un punto de llegada en el mapa.', 422);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function estadoHttp(): int
    {
        return $this->estadoHttp;
    }
}
