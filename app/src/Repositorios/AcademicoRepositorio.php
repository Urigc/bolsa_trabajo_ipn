<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

final class AcademicoRepositorio extends Repositorio
{
    public function unidadesParticipantes(): array
    {
        return $this->bd->consultar(
            "SELECT ua.id, ua.nombre, ua.siglas,
                    string_agg(c.nombre, ', ' ORDER BY c.nombre) AS carreras,
                    (SELECT COUNT(*)
                       FROM vacantes v
                      WHERE v.estado_vacante = 'ABIERTA'
                        AND v.area_id IN (SELECT c2.area_id FROM carreras c2 WHERE c2.unidad_id = ua.id AND c2.activo = 1)) AS vacantes_afines
               FROM unidades_academicas ua
               LEFT JOIN carreras c ON c.unidad_id = ua.id AND c.activo = 1
              WHERE ua.activo = 1
              GROUP BY ua.id, ua.nombre, ua.siglas
              ORDER BY ua.siglas"
        );
    }

    public function carrerasPorUnidad(): array
    {
        return self::agrupar($this->bd->consultar(
            "SELECT c.id, c.nombre, CONCAT(ua.siglas, ', ', ua.nombre) AS unidad
               FROM carreras c
               JOIN unidades_academicas ua ON ua.id = c.unidad_id
              WHERE c.activo = 1 AND ua.activo = 1
              ORDER BY ua.siglas, c.nombre"
        ), 'unidad');
    }

    public function carreraDisponible(int $carreraId): bool
    {
        return (bool) $this->bd->consultarValor(
            'SELECT EXISTS (
                SELECT 1 FROM carreras c
                  JOIN unidades_academicas ua ON ua.id = c.unidad_id AND ua.activo = 1
                 WHERE c.id = :id AND c.activo = 1
             )',
            ['id' => $carreraId]
        );
    }

    public function directorioUnidades(): array
    {
        return $this->bd->consultar(
            'SELECT ua.id, ua.nombre, ua.siglas, COUNT(c.id) AS total_carreras
               FROM unidades_academicas ua
               LEFT JOIN carreras c ON c.unidad_id = ua.id AND c.activo = 1
              WHERE ua.activo = 1
              GROUP BY ua.id, ua.nombre, ua.siglas
              ORDER BY ua.siglas'
        );
    }

    public function unidad(int $unidadId): ?array
    {
        return $this->bd->consultarFila(
            'SELECT id, nombre, siglas, anio_fundacion, ubicacion, descripcion, activo FROM unidades_academicas WHERE id = :id',
            ['id' => $unidadId]
        );
    }

    public function primeraUnidad(bool $soloActivas): int
    {
        return (int) $this->bd->consultarValor(
            'SELECT id FROM unidades_academicas WHERE activo = 1 OR :todas = 1 ORDER BY activo DESC, siglas LIMIT 1',
            ['todas' => (int) !$soloActivas]
        );
    }

    public function carrerasDeUnidad(int $unidadId, bool $soloActivas): array
    {
        return $this->bd->consultar(
            'SELECT c.id, c.nombre, c.perfil_ingreso, c.perfil_egreso, c.plan_estudios_url, c.activo, c.area_id,
                    ac.nombre AS nombre_area,
                    (SELECT COUNT(*) FROM perfiles_estudiante pe WHERE pe.carrera_id = c.id) AS estudiantes
               FROM carreras c
               JOIN areas_conocimiento ac ON ac.id = c.area_id
              WHERE c.unidad_id = :unidad_id AND (c.activo = 1 OR :todas = 1)
              ORDER BY c.activo DESC, c.nombre',
            ['unidad_id' => $unidadId, 'todas' => (int) !$soloActivas]
        );
    }

    public function unidadesAdministracion(string $busqueda, string $activo): array
    {
        $condiciones = ['1 = 1'];
        $parametros = [];

        if ($busqueda !== '') {
            $condiciones[] = '(ua.nombre ILIKE :b1 OR ua.siglas ILIKE :b2)';
            $patron = self::patronBusqueda($busqueda);
            $parametros += ['b1' => $patron, 'b2' => $patron];
        }

        if ($activo !== '') {
            $condiciones[] = 'ua.activo = :activo';
            $parametros['activo'] = (int) $activo;
        }

        return $this->bd->consultar(
            'SELECT ua.id, ua.nombre, ua.siglas, ua.anio_fundacion, ua.ubicacion, ua.activo,
                    COUNT(*) FILTER (WHERE c.activo = 1) AS carreras_activas,
                    COUNT(c.id) AS total_carreras
               FROM unidades_academicas ua
               LEFT JOIN carreras c ON c.unidad_id = ua.id
              WHERE ' . implode(' AND ', $condiciones) . '
              GROUP BY ua.id, ua.nombre, ua.siglas, ua.anio_fundacion, ua.ubicacion, ua.activo
              ORDER BY ua.activo DESC, ua.siglas',
            $parametros
        );
    }

    public function existeUnidad(string $nombre, string $siglas, int $exceptoId): bool
    {
        return (bool) $this->bd->consultarValor(
            'SELECT EXISTS (SELECT 1 FROM unidades_academicas WHERE (nombre = :nombre OR siglas = :siglas) AND id <> :id)',
            ['nombre' => $nombre, 'siglas' => $siglas, 'id' => $exceptoId]
        );
    }

    public function guardarUnidad(array $datos, ?int $unidadId): void
    {
        if ($unidadId === null) {
            $this->bd->ejecutar(
                'INSERT INTO unidades_academicas (nombre, siglas, anio_fundacion, ubicacion, descripcion)
                 VALUES (:nombre, :siglas, :anio_fundacion, :ubicacion, :descripcion)',
                $datos
            );

            return;
        }

        $this->bd->ejecutar(
            'UPDATE unidades_academicas
                SET nombre = :nombre, siglas = :siglas, anio_fundacion = :anio_fundacion, ubicacion = :ubicacion, descripcion = :descripcion
              WHERE id = :id',
            $datos + ['id' => $unidadId]
        );
    }

    public function cambiarActivoUnidad(int $unidadId, bool $activo): int
    {
        return $this->bd->ejecutar(
            'UPDATE unidades_academicas SET activo = :activo WHERE id = :id',
            ['activo' => (int) $activo, 'id' => $unidadId]
        );
    }

    public function resumenUnidad(int $unidadId): array
    {
        return $this->bd->consultarFila(
            "SELECT
                (SELECT COUNT(*) FROM carreras WHERE unidad_id = :u1 AND activo = 1) AS carreras_activas,
                (SELECT COUNT(*) FROM carreras WHERE unidad_id = :u2) AS carreras_total,
                (SELECT COUNT(*) FROM perfiles_estudiante WHERE unidad_id = :u3) AS estudiantes,
                (SELECT COUNT(*) FROM vacantes
                  WHERE estado_vacante = 'ABIERTA'
                    AND area_id IN (SELECT area_id FROM carreras WHERE unidad_id = :u4 AND activo = 1)) AS vacantes_afines",
            ['u1' => $unidadId, 'u2' => $unidadId, 'u3' => $unidadId, 'u4' => $unidadId]
        ) ?? [];
    }

    public function carrera(int $carreraId, int $unidadId): ?array
    {
        return $this->bd->consultarFila(
            'SELECT id, unidad_id, area_id, nombre, perfil_ingreso, perfil_egreso, plan_estudios_url, activo
               FROM carreras WHERE id = :id AND unidad_id = :unidad_id',
            ['id' => $carreraId, 'unidad_id' => $unidadId]
        );
    }

    public function existeCarrera(int $unidadId, string $nombre, int $exceptoId): bool
    {
        return (bool) $this->bd->consultarValor(
            'SELECT EXISTS (SELECT 1 FROM carreras WHERE unidad_id = :unidad_id AND nombre = :nombre AND id <> :id)',
            ['unidad_id' => $unidadId, 'nombre' => $nombre, 'id' => $exceptoId]
        );
    }

    public function guardarCarrera(int $unidadId, array $datos, ?int $carreraId): void
    {
        if ($carreraId === null) {
            $this->bd->ejecutar(
                'INSERT INTO carreras (unidad_id, area_id, nombre, perfil_ingreso, perfil_egreso, plan_estudios_url)
                 VALUES (:unidad_id, :area_id, :nombre, :perfil_ingreso, :perfil_egreso, :plan_estudios_url)',
                ['unidad_id' => $unidadId] + $datos
            );

            return;
        }

        $this->bd->ejecutar(
            'UPDATE carreras
                SET area_id = :area_id, nombre = :nombre, perfil_ingreso = :perfil_ingreso,
                    perfil_egreso = :perfil_egreso, plan_estudios_url = :plan_estudios_url
              WHERE id = :id AND unidad_id = :unidad_id',
            $datos + ['id' => $carreraId, 'unidad_id' => $unidadId]
        );
    }

    public function cambiarActivoCarrera(int $carreraId, int $unidadId, bool $activo): int
    {
        return $this->bd->ejecutar(
            'UPDATE carreras SET activo = :activo WHERE id = :id AND unidad_id = :unidad_id',
            ['activo' => (int) $activo, 'id' => $carreraId, 'unidad_id' => $unidadId]
        );
    }
}
