<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

final class UsuarioRepositorio extends Repositorio
{
    private const CABECERAS = [
        'ESTUDIANTE' => <<<'SQL'
             SELECT CONCAT(split_part(pe.nombre, ' ', 1), ' ', split_part(pe.apellidos, ' ', 1)) AS titulo,
                   CONCAT(ua.siglas, ', ', pe.semestre_actual, '.º semestre') AS detalle,
                   u.correo, u.foto_url, pe.semestre_actual, pe.carrera_id,
                   c.nombre AS nombre_carrera, c.area_id
              FROM usuarios u
              JOIN perfiles_estudiante pe ON pe.usuario_id = u.id
              JOIN carreras c ON c.id = pe.carrera_id
              JOIN unidades_academicas ua ON ua.id = pe.unidad_id
             WHERE u.id = :usuario_id AND u.activo = 1
            SQL,
        'EMPRESA' => <<<'SQL'
            SELECT em.nombre_comercial AS titulo,
                   CASE WHEN em.validada_admin = 1 THEN 'Empresa verificada' ELSE 'Validación pendiente' END AS detalle,
                   u.correo, u.foto_url, em.validada_admin
              FROM usuarios u
              JOIN perfiles_empresa em ON em.usuario_id = u.id
             WHERE u.id = :usuario_id AND u.activo = 1
            SQL,
        'ADMIN' => <<<'SQL'
             SELECT split_part(u.correo, '@', 1) AS titulo,
                   'Administración' AS detalle,
                   u.correo, u.foto_url
              FROM usuarios u
             WHERE u.id = :usuario_id AND u.activo = 1
            SQL,
    ];

    public function cabecera(int $usuarioId, string $rol): ?array
    {
        return isset(self::CABECERAS[$rol]) ? $this->bd->consultarFila(self::CABECERAS[$rol], ['usuario_id' => $usuarioId]) : null;
    }

    public function buscarCredenciales(string $correo): ?array
    {
        return $this->bd->consultarFila(
            'SELECT u.id, u.password_hash, u.activo, r.nombre AS rol,
                    COALESCE(pe.id, em.id, 0) AS perfil_id
               FROM usuarios u
               JOIN roles r ON r.id = u.rol_id
               LEFT JOIN perfiles_estudiante pe ON pe.usuario_id = u.id
               LEFT JOIN perfiles_empresa em ON em.usuario_id = u.id
              WHERE u.correo = :correo',
            ['correo' => $correo]
        );
    }

    public function existeCorreo(string $correo): bool
    {
        return (bool) $this->bd->consultarValor('SELECT EXISTS (SELECT 1 FROM usuarios WHERE correo = :correo)', ['correo' => $correo]);
    }

    public function crear(string $rol, string $correo, string $hash, ?string $fotoUrl): int
    {
        $this->bd->ejecutar(
            'INSERT INTO usuarios (rol_id, correo, password_hash, foto_url, acepta_terminos, activo)
             SELECT id, :correo, :hash, :foto_url, 1, 1 FROM roles WHERE nombre = :rol',
            ['correo' => $correo, 'hash' => $hash, 'foto_url' => $fotoUrl, 'rol' => $rol]
        );

        return $this->bd->ultimoId();
    }

    public function registrarAcceso(int $usuarioId, ?string $nuevoHash): void
    {
        $this->bd->ejecutar(
            'UPDATE usuarios SET ultimo_acceso = NOW(), password_hash = COALESCE(:hash, password_hash) WHERE id = :id',
            ['hash' => $nuevoHash, 'id' => $usuarioId]
        );
    }

    public function actualizarFoto(int $usuarioId, string $fotoUrl): ?string
    {
        $anterior = $this->bd->consultarValor('SELECT foto_url FROM usuarios WHERE id = :id', ['id' => $usuarioId]);
        $this->bd->ejecutar('UPDATE usuarios SET foto_url = :foto_url WHERE id = :id', ['foto_url' => $fotoUrl, 'id' => $usuarioId]);

        return $anterior;
    }
}
