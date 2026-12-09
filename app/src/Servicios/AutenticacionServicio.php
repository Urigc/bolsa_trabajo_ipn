<?php

declare(strict_types=1);

namespace NexoTalento\Servicios;

use NexoTalento\Repositorios\UsuarioRepositorio;
use NexoTalento\Seguridad\Sesion;

final class AutenticacionServicio
{
    private const HASH_SIMULADO = '$2y$10$5PBHg5WjjFbYqYs7X38fce0HCp1/lnKB5XKdhoBooaY5ZZXomrdHu';

    public function __construct(private readonly UsuarioRepositorio $usuarios = new UsuarioRepositorio())
    {
    }

    public function iniciarSesion(string $correo, string $contrasena): ?string
    {
        $usuario = $this->usuarios->buscarCredenciales($correo);

        if (!password_verify($contrasena, $usuario['password_hash'] ?? self::HASH_SIMULADO) || $usuario === null) {
            return 'El correo o la contraseña no son correctos.';
        }

        if ((int) $usuario['activo'] !== 1) {
            return 'Tu cuenta está suspendida. Comunícate con la administración.';
        }

        if ($usuario['rol'] !== 'ADMIN' && (int) $usuario['perfil_id'] === 0) {
            return 'Tu cuenta no tiene un perfil asociado. Comunícate con la administración.';
        }

        $nuevoHash = password_needs_rehash($usuario['password_hash'], PASSWORD_DEFAULT)
            ? password_hash($contrasena, PASSWORD_DEFAULT)
            : null;

        $this->usuarios->registrarAcceso((int) $usuario['id'], $nuevoHash);
        Sesion::autenticar((int) $usuario['id'], $usuario['rol'], (int) $usuario['perfil_id']);

        return null;
    }
}
