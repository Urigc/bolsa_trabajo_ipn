<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

final class EmpresaRepositorio extends Repositorio
{
    public function crear(int $usuarioId, array $datos): int
    {
        $this->bd->ejecutar(
            'INSERT INTO perfiles_empresa
                (usuario_id, nombre_comercial, razon_social, rfc, sector_giro, tamano_empresa, ubicacion, sitio_web, telefono_contacto, validada_admin)
             VALUES
                (:usuario_id, :nombre_comercial, :razon_social, :rfc, :sector_giro, :tamano_empresa, :ubicacion, :sitio_web, :telefono_contacto, 0)',
            ['usuario_id' => $usuarioId] + $datos
        );

        return $this->bd->ultimoId();
    }

    public function existeRfc(string $rfc): bool
    {
        return (bool) $this->bd->consultarValor('SELECT EXISTS (SELECT 1 FROM perfiles_empresa WHERE rfc = :rfc)', ['rfc' => $rfc]);
    }

    public function resumen(int $empresaId): array
    {
        return $this->bd->consultarFila(
            "SELECT
                (SELECT COUNT(*) FROM vacantes WHERE empresa_id = :e1 AND estado_vacante = 'ABIERTA') AS vacantes_activas,
                (SELECT COUNT(*) FROM vacantes WHERE empresa_id = :e2 AND estado_vacante = 'PAUSADA') AS vacantes_pausadas,
                COUNT(p.id) AS postulaciones,
                COUNT(*) FILTER (WHERE p.fecha_postulacion >= NOW() - INTERVAL '7 days') AS postulaciones_semana,
                COUNT(*) FILTER (WHERE p.estatus = 'ENTREVISTA') AS en_entrevista,
                COUNT(*) FILTER (WHERE p.estatus = 'ENVIADA') AS sin_revisar
               FROM postulaciones p
               JOIN vacantes v ON v.id = p.vacante_id
              WHERE v.empresa_id = :e3 AND p.estatus <> 'RETIRADA'",
            ['e1' => $empresaId, 'e2' => $empresaId, 'e3' => $empresaId]
        ) ?? [];
    }

    public function estaValidada(int $empresaId): bool
    {
        return (bool) $this->bd->consultarValor('SELECT validada_admin FROM perfiles_empresa WHERE id = :id', ['id' => $empresaId]);
    }
}
