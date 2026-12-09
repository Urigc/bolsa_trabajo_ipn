<?php

declare(strict_types=1);

namespace NexoTalento\Nucleo;

use RuntimeException;

final class Configuracion
{
    private static array $valores = [];

    public static function cargar(string $archivo): void
    {
        self::$valores = require $archivo;
    }

    public static function obtener(string $clave): mixed
    {
        $valor = self::$valores;

        foreach (explode('.', $clave) as $segmento) {
            if (!is_array($valor) || !array_key_exists($segmento, $valor)) {
                throw new RuntimeException("La clave de configuración {$clave} no existe.");
            }

            $valor = $valor[$segmento];
        }

        return $valor;
    }
}
