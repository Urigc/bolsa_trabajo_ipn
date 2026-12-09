<?php

declare(strict_types=1);

namespace NexoTalento\Nucleo;

use ErrorException;
use Throwable;

final class ManejadorErrores
{
    public static function registrar(bool $depuracion): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $depuracion ? '1' : '0');

        set_error_handler(static function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
            throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
        });

        set_exception_handler(static function (Throwable $error) use ($depuracion): void {
            error_log((string) $error);

            if (!headers_sent()) {
                http_response_code(500);
            }

            Vista::mostrar('error', [
                'titulo' => 'Algo salió mal',
                'mensaje' => $depuracion
                    ? $error->getMessage() . ' en ' . $error->getFile() . ':' . $error->getLine()
                    : 'No pudimos completar la operación. Inténtalo de nuevo en unos minutos.',
            ]);
        });
    }
}
