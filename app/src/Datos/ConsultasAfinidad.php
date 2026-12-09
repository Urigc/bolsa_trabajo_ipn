<?php

declare(strict_types=1);

namespace NexoTalento\Datos;

final class ConsultasAfinidad
{
    public const PUNTAJE = <<<'SQL'
        CAST(ROUND(
            CASE
                WHEN t.total_habilidades_vacante > 0 AND t.total_tecnologias_vacante > 0 THEN
                    (0.60 * t.habilidades_coincidentes / NULLIF(t.total_habilidades_vacante, 0)
                     + 0.40 * t.tecnologias_coincidentes / NULLIF(t.total_tecnologias_vacante, 0)) * 100
                WHEN t.total_habilidades_vacante > 0 THEN
                    t.habilidades_coincidentes::numeric / NULLIF(t.total_habilidades_vacante, 0) * 100
                WHEN t.total_tecnologias_vacante > 0 THEN
                    t.tecnologias_coincidentes::numeric / NULLIF(t.total_tecnologias_vacante, 0) * 100
                ELSE 0
            END, 2) AS DECIMAL(5,2))
        SQL;

    public const CONTEOS = <<<'SQL'
        (SELECT COUNT(*)
           FROM vacante_habilidades vh
           JOIN estudiante_habilidades eh
             ON eh.habilidad_id = vh.habilidad_id AND eh.estudiante_id = pe.id
          WHERE vh.vacante_id = v.id) AS habilidades_coincidentes,
        (SELECT COUNT(*)
           FROM vacante_habilidades vh
          WHERE vh.vacante_id = v.id) AS total_habilidades_vacante,
        (SELECT COUNT(*)
           FROM vacante_tecnologias vt
           JOIN estudiante_tecnologias et
             ON et.tecnologia_id = vt.tecnologia_id AND et.estudiante_id = pe.id
          WHERE vt.vacante_id = v.id) AS tecnologias_coincidentes,
        (SELECT COUNT(*)
           FROM vacante_tecnologias vt
          WHERE vt.vacante_id = v.id) AS total_tecnologias_vacante
        SQL;

    public const REQUISITOS = 'f.habilidades_coincidentes + f.tecnologias_coincidentes AS requisitos_cumplidos, '
        . 'f.total_habilidades_vacante + f.total_tecnologias_vacante AS requisitos_totales';

    public const FEED_VACANTES_ESTUDIANTE = <<<'SQL'
        SELECT t.*, %PUNTAJE% AS score_match
        FROM (
            SELECT
                pe.id AS estudiante_id,
                v.id AS vacante_id,
                v.titulo_puesto,
                v.descripcion,
                v.modalidad,
                v.tipo_jornada,
                v.ubicacion,
                v.sueldo_neto,
                v.semestre_minimo,
                v.fecha_publicacion,
                em.id AS empresa_id,
                em.nombre_comercial,
                em.sector_giro,
                em.validada_admin,
                ue.foto_url,
                v.area_id,
                ac.nombre AS nombre_area,
                ac.clave AS siglas_area,
                CASE WHEN v.area_id = c.area_id THEN 1 ELSE 0 END AS es_misma_area,
                CASE WHEN pe.semestre_actual >= v.semestre_minimo THEN 1 ELSE 0 END AS cumple_semestre,
                CASE WHEN EXISTS (
                    SELECT 1 FROM postulaciones po
                     WHERE po.vacante_id = v.id AND po.estudiante_id = pe.id
                ) THEN 1 ELSE 0 END AS ya_postulado,
                %CONTEOS%
            FROM perfiles_estudiante pe
            JOIN usuarios u ON u.id = pe.usuario_id AND u.activo = 1
            JOIN carreras c ON c.id = pe.carrera_id
            JOIN vacantes v ON v.estado_vacante = 'ABIERTA'
            JOIN areas_conocimiento ac ON ac.id = v.area_id
            JOIN perfiles_empresa em ON em.id = v.empresa_id
            JOIN usuarios ue ON ue.id = em.usuario_id AND ue.activo = 1
            WHERE pe.id = :estudiante_id
        ) AS t
        SQL;

    public const POSTULANTES_VACANTE = <<<'SQL'
        SELECT t.*, %PUNTAJE% AS score_match
        FROM (
            SELECT
                p.vacante_id,
                v.empresa_id,
                v.titulo_puesto,
                p.id AS postulacion_id,
                p.estatus,
                p.fecha_postulacion,
                p.nota_estudiante,
                pe.id AS estudiante_id,
                pe.nombre,
                pe.apellidos,
                u.correo,
                pe.telefono,
                u.foto_url,
                pe.semestre_actual,
                pe.resumen_profesional,
                ua.id AS unidad_id,
                ua.nombre AS nombre_unidad,
                ua.siglas AS siglas_unidad,
                c.id AS carrera_id,
                c.nombre AS nombre_carrera,
                c.area_id,
                %CONTEOS%
            FROM postulaciones p
            JOIN vacantes v ON v.id = p.vacante_id
            JOIN perfiles_estudiante pe ON pe.id = p.estudiante_id
            JOIN usuarios u ON u.id = pe.usuario_id
            JOIN unidades_academicas ua ON ua.id = pe.unidad_id
            JOIN carreras c ON c.id = pe.carrera_id
            WHERE p.vacante_id = :vacante_id
              AND v.empresa_id = :empresa_id
              AND p.estatus <> 'RETIRADA'
        ) AS t
        SQL;

    public const CANDIDATOS_SUGERIDOS_VACANTE = <<<'SQL'
        SELECT t.*, %PUNTAJE% AS score_match
        FROM (
            SELECT
                v.id AS vacante_id,
                v.empresa_id,
                v.titulo_puesto,
                v.area_id AS area_vacante_id,
                pe.id AS estudiante_id,
                pe.nombre,
                pe.apellidos,
                u.correo,
                pe.telefono,
                u.foto_url,
                pe.semestre_actual,
                pe.resumen_profesional,
                ua.id AS unidad_id,
                ua.nombre AS nombre_unidad,
                ua.siglas AS siglas_unidad,
                c.id AS carrera_id,
                c.nombre AS nombre_carrera,
                c.area_id,
                CASE WHEN v.area_id = c.area_id THEN 1 ELSE 0 END AS es_misma_area,
                CASE WHEN pe.semestre_actual >= v.semestre_minimo THEN 1 ELSE 0 END AS cumple_semestre,
                %CONTEOS%
            FROM vacantes v
            JOIN perfiles_empresa em ON em.id = v.empresa_id
            JOIN usuarios ue ON ue.id = em.usuario_id AND ue.activo = 1
            CROSS JOIN perfiles_estudiante pe
            JOIN usuarios u ON u.id = pe.usuario_id AND u.activo = 1
            JOIN unidades_academicas ua ON ua.id = pe.unidad_id
            JOIN carreras c ON c.id = pe.carrera_id
            WHERE v.id = :vacante_id
              AND v.empresa_id = :empresa_id
              AND v.estado_vacante = 'ABIERTA'
              AND NOT EXISTS (
                  SELECT 1 FROM postulaciones po
                   WHERE po.vacante_id = v.id AND po.estudiante_id = pe.id
              )
        ) AS t
        SQL;

    public const RESUMEN_ADMINISTRATIVO = <<<'SQL'
        SELECT
            (SELECT COUNT(*) FROM unidades_academicas WHERE activo = 1) AS total_unidades_activas,
            (SELECT COUNT(*) FROM carreras) AS total_carreras,
            (SELECT COUNT(*) FROM perfiles_estudiante) AS total_estudiantes,
            (SELECT COUNT(*) FROM perfiles_empresa) AS total_empresas,
            (SELECT COUNT(*) FROM perfiles_empresa WHERE validada_admin = 1) AS total_empresas_validadas,
            (SELECT COUNT(*) FROM vacantes WHERE estado_vacante = 'ABIERTA') AS total_vacantes_abiertas,
            (SELECT COUNT(*) FROM postulaciones) AS total_postulaciones
        SQL;

    public static function armar(string $consulta): string
    {
        return strtr($consulta, ['%PUNTAJE%' => self::PUNTAJE, '%CONTEOS%' => self::CONTEOS]);
    }
}
