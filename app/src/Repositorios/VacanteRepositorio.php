<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

use NexoTalento\Datos\Conexion;
use NexoTalento\Datos\ConsultasAfinidad;

final class VacanteRepositorio extends Repositorio
{
    private const ORDENES = [
        'afinidad' => 'f.score_match DESC, f.fecha_publicacion DESC',
        'recientes' => 'f.fecha_publicacion DESC',
        'sueldo' => 'f.sueldo_neto DESC, f.score_match DESC',
    ];

    public function feed(int $estudianteId, array $filtros, int $limite, int $desplazamiento): array
    {
        $condiciones = ['1 = 1'];
        $parametros = ['estudiante_id' => $estudianteId];

        if ($filtros['q'] !== '') {
            $condiciones[] = '(f.titulo_puesto ILIKE :q1 OR f.descripcion ILIKE :q2 OR f.nombre_comercial ILIKE :q3)';
            $patron = self::patronBusqueda($filtros['q']);
            $parametros += ['q1' => $patron, 'q2' => $patron, 'q3' => $patron];
        }

        if ($filtros['area_id'] > 0) {
            $condiciones[] = 'f.area_id = :area_id';
            $parametros['area_id'] = $filtros['area_id'];
        }

        foreach (['modalidad' => 'modalidad', 'jornada' => 'tipo_jornada'] as $filtro => $columna) {
            if ($filtros[$filtro] !== []) {
                [$marcadores, $valores] = Conexion::marcadores($filtro, $filtros[$filtro]);
                $condiciones[] = "f.{$columna} IN ({$marcadores})";
                $parametros += $valores;
            }
        }

        if ($filtros['sueldo_min'] > 0) {
            $condiciones[] = 'f.sueldo_neto >= :sueldo_min';
            $parametros['sueldo_min'] = $filtros['sueldo_min'];
        }

        if ($filtros['sueldo_max'] > 0) {
            $condiciones[] = 'f.sueldo_neto <= :sueldo_max';
            $parametros['sueldo_max'] = $filtros['sueldo_max'];
        }

        if ($filtros['solo_elegibles']) {
            $condiciones[] = 'f.cumple_semestre = 1';
        }

        if ($filtros['solo_mi_area']) {
            $condiciones[] = 'f.es_misma_area = 1';
        }

        if ($filtros['ocultar_postuladas']) {
            $condiciones[] = 'f.ya_postulado = 0';
        }

        $origen = '(' . ConsultasAfinidad::armar(ConsultasAfinidad::FEED_VACANTES_ESTUDIANTE) . ') AS f WHERE ' . implode(' AND ', $condiciones);
        $orden = self::ORDENES[$filtros['orden']] ?? self::ORDENES['afinidad'];

        return [
            'total' => (int) $this->bd->consultarValor("SELECT COUNT(*) FROM {$origen}", $parametros),
            'filas' => $this->bd->consultar(
                "SELECT f.*, " . ConsultasAfinidad::REQUISITOS . " FROM {$origen} ORDER BY {$orden} LIMIT :limite OFFSET :desplazamiento",
                $parametros + ['limite' => $limite, 'desplazamiento' => $desplazamiento]
            ),
        ];
    }

    public function requisitosParaEstudiante(int $estudianteId, array $vacanteIds): array
    {
        if ($vacanteIds === []) {
            return [];
        }

        [$habilidades, $parametrosHabilidades] = Conexion::marcadores('h', $vacanteIds);
        [$tecnologias, $parametrosTecnologias] = Conexion::marcadores('t', $vacanteIds);

        $filas = $this->bd->consultar(
            "SELECT vh.vacante_id, ch.nombre, (eh.estudiante_id IS NOT NULL) AS cumple
               FROM vacante_habilidades vh
               JOIN catalogo_habilidades ch ON ch.id = vh.habilidad_id
               LEFT JOIN estudiante_habilidades eh ON eh.habilidad_id = vh.habilidad_id AND eh.estudiante_id = :e1
              WHERE vh.vacante_id IN ({$habilidades})
             UNION ALL
             SELECT vt.vacante_id, ct.nombre, (et.estudiante_id IS NOT NULL) AS cumple
               FROM vacante_tecnologias vt
               JOIN catalogo_tecnologias ct ON ct.id = vt.tecnologia_id
               LEFT JOIN estudiante_tecnologias et ON et.tecnologia_id = vt.tecnologia_id AND et.estudiante_id = :e2
              WHERE vt.vacante_id IN ({$tecnologias})
             ORDER BY vacante_id, cumple DESC, nombre",
            ['e1' => $estudianteId, 'e2' => $estudianteId] + $parametrosHabilidades + $parametrosTecnologias
        );

        return self::agrupar($filas, 'vacante_id');
    }

    public function deEmpresa(int $empresaId, string $estado): array
    {
        $filtro = $estado === '' ? '' : 'AND v.estado_vacante = :estado';
        $parametros = ['empresa_id' => $empresaId, 'empresa_afinidad' => $empresaId] + ($estado === '' ? [] : ['estado' => $estado]);

        return $this->bd->consultar(
            "SELECT v.id, v.titulo_puesto, v.modalidad, v.tipo_jornada, v.ubicacion, v.sueldo_neto,
                    v.estado_vacante, v.fecha_publicacion, ac.nombre AS nombre_area,
                    (SELECT COUNT(*) FROM postulaciones p WHERE p.vacante_id = v.id AND p.estatus <> 'RETIRADA') AS total_postulaciones,
                    (SELECT COUNT(*) FROM postulaciones p WHERE p.vacante_id = v.id AND p.estatus = 'ENVIADA') AS sin_revisar,
                    (SELECT COUNT(*) FROM postulaciones p WHERE p.vacante_id = v.id AND p.estatus = 'SELECCIONADO') AS seleccionados,
                    a.afinidad_promedio
               FROM vacantes v
               JOIN areas_conocimiento ac ON ac.id = v.area_id
               LEFT JOIN (
                    SELECT t.vacante_id, ROUND(AVG(" . ConsultasAfinidad::PUNTAJE . ")) AS afinidad_promedio
                      FROM (
                           SELECT v.id AS vacante_id, " . ConsultasAfinidad::CONTEOS . "
                             FROM postulaciones p
                             JOIN vacantes v ON v.id = p.vacante_id
                             JOIN perfiles_estudiante pe ON pe.id = p.estudiante_id
                            WHERE v.empresa_id = :empresa_afinidad AND p.estatus <> 'RETIRADA'
                      ) AS t
                     GROUP BY t.vacante_id
               ) AS a ON a.vacante_id = v.id
              WHERE v.empresa_id = :empresa_id {$filtro}
              ORDER BY array_position(ARRAY['ABIERTA', 'PAUSADA', 'CERRADA'], v.estado_vacante::text), v.fecha_publicacion DESC",
            $parametros
        );
    }

    public function conteosPorEstado(int $empresaId): array
    {
        $conteos = ['' => 0, 'ABIERTA' => 0, 'PAUSADA' => 0, 'CERRADA' => 0];

        foreach ($this->bd->consultar(
            'SELECT estado_vacante, COUNT(*) AS total FROM vacantes WHERE empresa_id = :id GROUP BY estado_vacante',
            ['id' => $empresaId]
        ) as $fila) {
            $conteos[$fila['estado_vacante']] = (int) $fila['total'];
            $conteos[''] += (int) $fila['total'];
        }

        return $conteos;
    }

    public function deEmpresaPorId(int $vacanteId, int $empresaId): ?array
    {
        $vacante = $this->bd->consultarFila(
            'SELECT v.*, ac.nombre AS nombre_area
               FROM vacantes v
               JOIN areas_conocimiento ac ON ac.id = v.area_id
              WHERE v.id = :id AND v.empresa_id = :empresa_id',
            ['id' => $vacanteId, 'empresa_id' => $empresaId]
        );

        if ($vacante === null) {
            return null;
        }

        $vacante['habilidades'] = array_column(
            $this->bd->consultar('SELECT habilidad_id FROM vacante_habilidades WHERE vacante_id = :id', ['id' => $vacanteId]),
            'habilidad_id'
        );
        $vacante['tecnologias'] = array_column(
            $this->bd->consultar('SELECT tecnologia_id FROM vacante_tecnologias WHERE vacante_id = :id', ['id' => $vacanteId]),
            'tecnologia_id'
        );

        return $vacante;
    }

    public function guardar(int $empresaId, array $datos, array $habilidades, array $tecnologias, ?int $vacanteId): int
    {
        return $this->bd->transaccion(function (Conexion $bd) use ($empresaId, $datos, $habilidades, $tecnologias, $vacanteId): int {
            $campos = [
                'area_id' => $datos['area_id'],
                'titulo_puesto' => $datos['titulo_puesto'],
                'descripcion' => $datos['descripcion'],
                'modalidad' => $datos['modalidad'],
                'tipo_jornada' => $datos['tipo_jornada'],
                'ubicacion' => $datos['ubicacion'],
                'sueldo_neto' => (string) $datos['sueldo_neto'],
                'semestre_minimo' => $datos['semestre_minimo'],
                'empresa_id' => $empresaId,
            ];

            if ($vacanteId === null) {
                $bd->ejecutar(
                    'INSERT INTO vacantes (empresa_id, area_id, titulo_puesto, descripcion, modalidad, tipo_jornada, ubicacion, sueldo_neto, semestre_minimo)
                     VALUES (:empresa_id, :area_id, :titulo_puesto, :descripcion, :modalidad, :tipo_jornada, :ubicacion, :sueldo_neto, :semestre_minimo)',
                    $campos
                );
                $vacanteId = $bd->ultimoId();
            } else {
                $bd->ejecutar(
                    "UPDATE vacantes
                        SET area_id = :area_id, titulo_puesto = :titulo_puesto, descripcion = :descripcion, modalidad = :modalidad,
                            tipo_jornada = :tipo_jornada, ubicacion = :ubicacion, sueldo_neto = :sueldo_neto, semestre_minimo = :semestre_minimo
                      WHERE id = :id AND empresa_id = :empresa_id AND estado_vacante <> 'CERRADA'",
                    $campos + ['id' => $vacanteId]
                );
                $bd->ejecutar('DELETE FROM vacante_habilidades WHERE vacante_id = :id', ['id' => $vacanteId]);
                $bd->ejecutar('DELETE FROM vacante_tecnologias WHERE vacante_id = :id', ['id' => $vacanteId]);
            }

            if ($habilidades !== []) {
                [$marcadores, $parametros] = Conexion::marcadores('h', $habilidades);
                $bd->ejecutar(
                    "INSERT INTO vacante_habilidades (vacante_id, habilidad_id, obligatoria)
                     SELECT CAST(:vacante_id AS integer), id, TRUE FROM catalogo_habilidades WHERE activo AND id IN ({$marcadores})",
                    ['vacante_id' => $vacanteId] + $parametros
                );
            }

            if ($tecnologias !== []) {
                [$marcadores, $parametros] = Conexion::marcadores('t', $tecnologias);
                $bd->ejecutar(
                    "INSERT INTO vacante_tecnologias (vacante_id, tecnologia_id, obligatoria)
                     SELECT CAST(:vacante_id AS integer), id, TRUE FROM catalogo_tecnologias WHERE activo AND id IN ({$marcadores})",
                    ['vacante_id' => $vacanteId] + $parametros
                );
            }

            return $vacanteId;
        });
    }

    public function cambiarEstado(int $vacanteId, int $empresaId, string $estado): int
    {
        return $this->bd->ejecutar(
            "UPDATE vacantes SET estado_vacante = :estado
              WHERE id = :id AND empresa_id = :empresa_id AND estado_vacante <> 'CERRADA' AND estado_vacante <> :actual",
            ['estado' => $estado, 'id' => $vacanteId, 'empresa_id' => $empresaId, 'actual' => $estado]
        );
    }
}
