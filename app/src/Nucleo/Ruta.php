<?php

declare(strict_types=1);

namespace NexoTalento\Nucleo;

final class Ruta
{
    private static ?string $base = null;

    public static function base(): string
    {
        if (self::$base !== null) {
            return self::$base;
        }

        $raiz = self::normalizar(dirname(__DIR__, 3));
        $script = self::normalizar((string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $nombre = self::normalizar($_SERVER['SCRIPT_NAME'] ?? '');
        $relativa = str_starts_with($script, $raiz) ? substr($script, strlen($raiz)) : '';

        return self::$base = $relativa !== '' && str_ends_with($nombre, $relativa)
            ? substr($nombre, 0, -strlen($relativa))
            : '';
    }

    public static function url(string $ruta = ''): string
    {
        return self::base() . '/' . ltrim($ruta, '/');
    }

    public static function redirigir(string $ruta): never
    {
        header('Location: ' . self::url($ruta), true, 303);
        exit;
    }

    public static function volver(): never
    {
        $destino = $_SERVER['REQUEST_URI'] ?? '/';

        if (!str_starts_with($destino, '/') || str_starts_with($destino, '//')) {
            $destino = self::url();
        }

        header('Location: ' . $destino, true, 303);
        exit;
    }

    private static function normalizar(string $ruta): string
    {
        return rtrim(str_replace('\\', '/', $ruta), '/');
    }
}
