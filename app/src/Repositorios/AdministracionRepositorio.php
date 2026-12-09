<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

use NexoTalento\Datos\ConsultasAfinidad;

final class AdministracionRepositorio extends Repositorio
{
    public function resumen(): array
    {
        return $this->bd->consultarFila(ConsultasAfinidad::RESUMEN_ADMINISTRATIVO) ?? [];
    }

    public function empresas(string $busqueda, string $estado): array
    {
        $condiciones = ['1 = 1'];
        $parametros = [];

        if ($busqueda !== '') {
            $condiciones[] = '(em.nombre_comercial LIKE :b1 OR em.razon_social LIKE :b2 OR em.rfc LIKE :b3)';
            $patron = self::patronBusqueda($busqueda);
            $parametros += ['b1' => $patron, 'b2' => $patron, 'b3' => $patron];
        }

        $condiciones[] = match ($estado) {
            'pendientes' => 'em.validada_admin = 0',
            'validadas' => 'em.validada_admin = 1',
            'suspendidas' => 'u.activo = 0',
            default => '1 = 1',
        };

        return $this->bd->consultar(
            "SELECT em.id, em.nombre_comercial, em.razon_social, em.rfc, em.sector_giro, em.telefono_contacto,
                    em.sitio_web, em.validada_admin, u.correo, u.activo, u.foto_url,
                    (SELECT COUNT(*) FROM vacantes v WHERE v.empresa_id = em.id AND v.estado_vacante = 'ABIERTA') AS vacantes_abiertas
               FROM perfiles_empresa em
               JOIN usuarios u ON u.id = em.usuario_id
              WHERE " . implode(' AND ', $condiciones) . '
              ORDER BY em.validada_admin, em.nombre_comercial',
            $parametros
        );
    }

    public function conteosEmpresas(): array
    {
        return $this->bd->consultarFila(
            'SELECT COUNT(*) AS todas,
                    COALESCE(SUM(em.validada_admin = 0), 0) AS pendientes,
                    COALESCE(SUM(em.validada_admin = 1), 0) AS validadas,
                    COALESCE(SUM(u.activo = 0), 0) AS suspendidas
               FROM perfiles_empresa em
               JOIN usuarios u ON u.id = em.usuario_id'
        ) ?? [];
    }

    public function cambiarValidacion(int $empresaId, bool $validada): int
    {
        return $this->bd->ejecutar(
            'UPDATE perfiles_empresa SET validada_admin = :validada WHERE id = :id',
            ['validada' => (int) $validada, 'id' => $empresaId]
        );
    }

    public function cambiarActivoEmpresa(int $empresaId, bool $activo): int
    {
        return $this->bd->ejecutar(
            'UPDATE usuarios u JOIN perfiles_empresa em ON em.usuario_id = u.id SET u.activo = :activo WHERE em.id = :id',
            ['activo' => (int) $activo, 'id' => $empresaId]
        );
    }
}
