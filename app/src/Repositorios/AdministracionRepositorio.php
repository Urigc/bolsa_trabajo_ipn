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
            $condiciones[] = '(em.nombre_comercial ILIKE :b1 OR em.razon_social ILIKE :b2 OR em.rfc ILIKE :b3)';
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
                    COUNT(*) FILTER (WHERE em.validada_admin = 0) AS pendientes,
                    COUNT(*) FILTER (WHERE em.validada_admin = 1) AS validadas,
                    COUNT(*) FILTER (WHERE u.activo = 0) AS suspendidas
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
            'UPDATE usuarios SET activo = :activo WHERE id = (SELECT usuario_id FROM perfiles_empresa WHERE id = :id)',
            ['activo' => (int) $activo, 'id' => $empresaId]
        );
    }
}
