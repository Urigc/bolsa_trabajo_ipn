<?php

declare(strict_types=1);

namespace NexoTalento\Seguridad;

use NexoTalento\Nucleo\Ruta;
use NexoTalento\Repositorios\UsuarioRepositorio;

final class Acceso
{
    public const ADMIN = 'ADMIN';
    public const ESTUDIANTE = 'ESTUDIANTE';
    public const EMPRESA = 'EMPRESA';

    private const INICIOS = [
        self::ADMIN => 'admin/unidades.php',
        self::ESTUDIANTE => 'estudiante/feed.php',
        self::EMPRESA => 'empresa/vacantes.php',
    ];

    public static function exigir(string $rol): array
    {
        $cuenta = Sesion::cuenta();

        if ($cuenta === null) {
            Sesion::avisar('Inicia sesión para continuar.', 'error');
            Ruta::redirigir('login.php');
        }

        if ($cuenta['rol'] !== $rol) {
            Ruta::redirigir(self::inicio($cuenta['rol']));
        }

        $cabecera = (new UsuarioRepositorio())->cabecera($cuenta['usuario_id'], $cuenta['rol']);

        if ($cabecera === null) {
            Sesion::cerrar();
            Sesion::avisar('Tu cuenta no está activa. Comunícate con la administración.', 'error');
            Ruta::redirigir('login.php');
        }

        return $cuenta + $cabecera;
    }

    public static function inicio(string $rol): string
    {
        return self::INICIOS[$rol] ?? 'index.php';
    }

    public static function redirigirSiAutenticado(): void
    {
        $cuenta = Sesion::cuenta();

        if ($cuenta !== null) {
            Ruta::redirigir(self::inicio($cuenta['rol']));
        }
    }
}
