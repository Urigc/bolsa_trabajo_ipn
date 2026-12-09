<?php

declare(strict_types=1);

namespace NexoTalento\Nucleo;

use NexoTalento\Seguridad\Sesion;
use RuntimeException;
use Throwable;

final class Vista
{
    public static function mostrar(string $plantilla, array $datos = []): void
    {
        $archivo = self::ruta($plantilla);

        if (!is_file($archivo)) {
            throw new RuntimeException("La vista {$plantilla} no existe.");
        }

        $nivel = ob_get_level();
        ob_start();

        try {
            (static function (string $__archivo, array $__datos): void {
                extract($__datos, EXTR_SKIP);
                require $__archivo;
            })($archivo, $datos);
            ob_end_flush();
        } catch (Throwable $error) {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }

            throw $error;
        }
    }

    public static function pagina(string $plantilla, array $datos = []): void
    {
        self::mostrar($plantilla, $datos + [
            'aviso' => Sesion::tomarAviso(),
            'errores' => [],
            'valores' => [],
            'cuenta' => null,
            'modales' => false,
        ]);
    }

    public static function ruta(string $plantilla): string
    {
        return dirname(__DIR__, 2) . '/vistas/' . $plantilla . '.php';
    }
}
