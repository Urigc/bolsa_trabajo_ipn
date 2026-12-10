<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

use NexoTalento\Datos\Conexion;
use NexoTalento\Datos\ConsultasAfinidad;

final class PostulacionRepositorio extends Repositorio
{
    public const EN_PROCESO = ['ENVIADA', 'EN_REVISION', 'ENTREVISTA'];
    public const FINALIZADAS = ['SELECCIONADO', 'RECHAZADA', 'RETIRADA'];

    public function crear(int $estudianteId, int $vacanteId, ?string $nota): int
    {
        return $this->bd->ejecutar(
            'INSERT INTO postulaciones (vacante_id, estudiante_id, nota_estudiante)
             SELECT v.id, pe.id, :nota
               FROM vacantes v
               JOIN perfiles_estudiante pe ON pe.id = :estudiante_id
              WHERE v.id = :vacante_id AND pe.semestre_actual >= v.semestre_minimo',
            ['nota' => $nota, 'estudiante_id' => $estudianteId, 'vacante_id' => $vacanteId]
        );
    }

    public function deEstudiante(int $estudianteId, array $estatus): array
    {
        $filtro = '';
        $parametros = ['estudiante_id' => $estudianteId];

        if ($estatus !== []) {
            [$marcadores, $valores] = Conexion::marcadores('s', $estatus);
            $filtro = "WHERE t.estatus IN ({$marcadores})";
            $parametros += $valores;
        }

        return $this->bd->consultar(
            'SELECT t.*, ' . ConsultasAfinidad::PUNTAJE . " AS score_match,
                    t.estatus IN ('ENVIADA', 'EN_REVISION', 'ENTREVISTA') AS retirable
               FROM (
                    SELECT p.id AS postulacion_id, p.estatus, p.fecha_postulacion, p.nota_estudiante,
                           v.id AS vacante_id, v.titulo_puesto, v.modalidad, v.tipo_jornada, v.sueldo_neto, v.estado_vacante,
                           ac.nombre AS nombre_area, em.nombre_comercial,
                           " . ConsultasAfinidad::CONTEOS . "
                      FROM postulaciones p
                      JOIN perfiles_estudiante pe ON pe.id = p.estudiante_id
                      JOIN vacantes v ON v.id = p.vacante_id
                      JOIN areas_conocimiento ac ON ac.id = v.area_id
                      JOIN perfiles_empresa em ON em.id = v.empresa_id
                     WHERE p.estudiante_id = :estudiante_id
               ) AS t
               {$filtro}
              ORDER BY array_position(ARRAY['ENTREVISTA', 'EN_REVISION', 'ENVIADA', 'SELECCIONADO', 'RECHAZADA', 'RETIRADA'], t.estatus::text),
                       t.fecha_postulacion DESC",
            $parametros
        );
    }

    public function conteosEstudiante(int $estudianteId): array
    {
        return $this->bd->consultarFila(
            "SELECT COUNT(*) AS todas,
                    COUNT(*) FILTER (WHERE estatus IN ('ENVIADA', 'EN_REVISION', 'ENTREVISTA')) AS en_proceso,
                    COUNT(*) FILTER (WHERE estatus IN ('SELECCIONADO', 'RECHAZADA', 'RETIRADA')) AS finalizadas
               FROM postulaciones
              WHERE estudiante_id = :id",
            ['id' => $estudianteId]
        ) ?? ['todas' => 0, 'en_proceso' => 0, 'finalizadas' => 0];
    }

    public function retirar(int $postulacionId, int $estudianteId): int
    {
        return $this->bd->ejecutar(
            "UPDATE postulaciones SET estatus = 'RETIRADA'
              WHERE id = :id AND estudiante_id = :estudiante_id AND estatus IN ('ENVIADA', 'EN_REVISION', 'ENTREVISTA')",
            ['id' => $postulacionId, 'estudiante_id' => $estudianteId]
        );
    }

    public function postulantes(int $vacanteId, int $empresaId, string $estatus): array
    {
        $filtro = $estatus === '' ? '' : 'WHERE f.estatus = :estatus';
        $parametros = ['vacante_id' => $vacanteId, 'empresa_id' => $empresaId] + ($estatus === '' ? [] : ['estatus' => $estatus]);

        return $this->bd->consultar(
            'SELECT f.*, ' . ConsultasAfinidad::REQUISITOS . ' FROM (' . ConsultasAfinidad::armar(ConsultasAfinidad::POSTULANTES_VACANTE) . ") AS f
             {$filtro}
             ORDER BY f.score_match DESC, f.fecha_postulacion ASC",
            $parametros
        );
    }

    public function resumenVacante(int $vacanteId, int $empresaId): array
    {
        $fila = $this->bd->consultarFila(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE f.estatus = 'ENVIADA') AS sin_revisar,
                    COUNT(*) FILTER (WHERE f.estatus = 'ENTREVISTA') AS en_entrevista,
                    ROUND(AVG(f.score_match)) AS afinidad_promedio
               FROM (" . ConsultasAfinidad::armar(ConsultasAfinidad::POSTULANTES_VACANTE) . ') AS f',
            ['vacante_id' => $vacanteId, 'empresa_id' => $empresaId]
        );

        $conteos = array_fill_keys(['', 'ENVIADA', 'EN_REVISION', 'ENTREVISTA', 'SELECCIONADO', 'RECHAZADA'], 0);

        foreach ($this->bd->consultar(
            "SELECT p.estatus, COUNT(*) AS total
               FROM postulaciones p
               JOIN vacantes v ON v.id = p.vacante_id
              WHERE p.vacante_id = :vacante_id AND v.empresa_id = :empresa_id AND p.estatus <> 'RETIRADA'
              GROUP BY p.estatus",
            ['vacante_id' => $vacanteId, 'empresa_id' => $empresaId]
        ) as $grupo) {
            $conteos[$grupo['estatus']] = (int) $grupo['total'];
            $conteos[''] += (int) $grupo['total'];
        }

        return ($fila ?? []) + ['conteos' => $conteos];
    }

    public function sugeridos(int $vacanteId, int $empresaId, float $umbral, int $limite): array
    {
        return $this->bd->consultar(
            'SELECT f.*, ' . ConsultasAfinidad::REQUISITOS . ' FROM (' . ConsultasAfinidad::armar(ConsultasAfinidad::CANDIDATOS_SUGERIDOS_VACANTE) . ') AS f
              WHERE f.score_match >= :umbral
              ORDER BY f.score_match DESC, f.semestre_actual DESC
              LIMIT :limite',
            ['vacante_id' => $vacanteId, 'empresa_id' => $empresaId, 'umbral' => (string) $umbral, 'limite' => $limite]
        );
    }

    public function requisitosDeEstudiantes(int $vacanteId, array $estudianteIds): array
    {
        if ($estudianteIds === []) {
            return [];
        }

        [$habilidades, $parametrosHabilidades] = Conexion::marcadores('h', $estudianteIds);
        [$tecnologias, $parametrosTecnologias] = Conexion::marcadores('t', $estudianteIds);

        $filas = $this->bd->consultar(
            "SELECT pe.id AS estudiante_id, ch.nombre, (eh.estudiante_id IS NOT NULL) AS cumple
               FROM vacante_habilidades vh
               JOIN catalogo_habilidades ch ON ch.id = vh.habilidad_id
               JOIN perfiles_estudiante pe ON pe.id IN ({$habilidades})
               LEFT JOIN estudiante_habilidades eh ON eh.habilidad_id = vh.habilidad_id AND eh.estudiante_id = pe.id
              WHERE vh.vacante_id = :v1
             UNION ALL
             SELECT pe.id AS estudiante_id, ct.nombre, (et.estudiante_id IS NOT NULL) AS cumple
               FROM vacante_tecnologias vt
               JOIN catalogo_tecnologias ct ON ct.id = vt.tecnologia_id
               JOIN perfiles_estudiante pe ON pe.id IN ({$tecnologias})
               LEFT JOIN estudiante_tecnologias et ON et.tecnologia_id = vt.tecnologia_id AND et.estudiante_id = pe.id
              WHERE vt.vacante_id = :v2
             ORDER BY estudiante_id, cumple DESC, nombre",
            ['v1' => $vacanteId, 'v2' => $vacanteId] + $parametrosHabilidades + $parametrosTecnologias
        );

        return self::agrupar($filas, 'estudiante_id');
    }

    public function cambiarEstatus(int $postulacionId, int $empresaId, string $estatus): int
    {
        return $this->bd->ejecutar(
            "UPDATE postulaciones p
               JOIN vacantes v ON v.id = p.vacante_id
                SET p.estatus = :estatus
              WHERE p.id = :id AND v.empresa_id = :empresa_id AND p.estatus <> 'RETIRADA'",
            ['estatus' => $estatus, 'id' => $postulacionId, 'empresa_id' => $empresaId]
        );
    }
}
