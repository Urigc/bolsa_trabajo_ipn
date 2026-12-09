<?php

declare(strict_types=1);

namespace NexoTalento\Seguridad;

final class Sesion
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('nexotalento');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function autenticar(int $usuarioId, string $rol, int $perfilId): void
    {
        session_regenerate_id(true);
        $_SESSION['cuenta'] = ['usuario_id' => $usuarioId, 'rol' => $rol, 'perfil_id' => $perfilId];
    }

    public static function cuenta(): ?array
    {
        return $_SESSION['cuenta'] ?? null;
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function token(): string
    {
        return $_SESSION['token'] ??= bin2hex(random_bytes(32));
    }

    public static function tokenValido(mixed $token): bool
    {
        return is_string($token) && isset($_SESSION['token']) && hash_equals($_SESSION['token'], $token);
    }

    public static function avisar(string $mensaje, string $tipo = 'exito'): void
    {
        $_SESSION['aviso'] = ['mensaje' => $mensaje, 'tipo' => $tipo];
    }

    public static function tomarAviso(): ?array
    {
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);

        return $aviso;
    }
}
