<?php

declare(strict_types=1);

namespace NexoTalento\Nucleo;

use NexoTalento\Seguridad\Sesion;

final class Peticion
{
    public static function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    public static function accion(): string
    {
        return is_string($_POST['accion'] ?? null) ? $_POST['accion'] : '';
    }

    public static function datos(): array
    {
        return $_POST;
    }

    public static function texto(string $clave, int $maximo = 100): string
    {
        $valor = $_GET[$clave] ?? '';

        return is_string($valor) ? mb_substr(trim($valor), 0, $maximo) : '';
    }

    public static function entero(string $clave, int $porDefecto = 0): int
    {
        $valor = filter_var($_GET[$clave] ?? null, FILTER_VALIDATE_INT);

        return $valor === false ? $porDefecto : $valor;
    }

    public static function opciones(string $clave, array $permitidas): array
    {
        $valores = $_GET[$clave] ?? [];

        return is_array($valores) ? array_values(array_intersect($permitidas, $valores)) : [];
    }

    public static function opcion(string $clave, array $permitidas, string $porDefecto = ''): string
    {
        $valor = $_GET[$clave] ?? '';

        return is_string($valor) && in_array($valor, $permitidas, true) ? $valor : $porDefecto;
    }

    public static function archivo(string $clave): ?array
    {
        $archivo = $_FILES[$clave] ?? null;

        return is_array($archivo) && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $archivo : null;
    }

    public static function exigirToken(): void
    {
        if (!Sesion::tokenValido($_POST['token'] ?? null)) {
            http_response_code(419);
            Vista::mostrar('error', [
                'titulo' => 'La sesión expiró',
                'mensaje' => 'El formulario tardó demasiado o se envió desde otra pestaña. Regresa e inténtalo de nuevo.',
            ]);
            exit;
        }
    }
}
