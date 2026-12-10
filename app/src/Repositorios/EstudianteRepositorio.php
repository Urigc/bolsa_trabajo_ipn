<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

use NexoTalento\Datos\Conexion;

final class EstudianteRepositorio extends Repositorio
{
    public function crear(int $usuarioId, array $datos): int
    {
        $this->bd->ejecutar(
            'INSERT INTO perfiles_estudiante
                (usuario_id, unidad_id, carrera_id, nombre, apellidos, fecha_nacimiento, sexo, telefono, no_boleta, semestre_actual)
             SELECT :usuario_id, c.unidad_id, c.id, :nombre, :apellidos, :fecha_nacimiento, :sexo, :telefono, :no_boleta, :semestre_actual
               FROM carreras c
               JOIN unidades_academicas ua ON ua.id = c.unidad_id AND ua.activo = 1
              WHERE c.id = :carrera_id AND c.activo = 1',
            [
                'usuario_id' => $usuarioId,
                'nombre' => $datos['nombre'],
                'apellidos' => $datos['apellidos'],
                'fecha_nacimiento' => $datos['fecha_nacimiento'],
                'sexo' => $datos['sexo'],
                'telefono' => $datos['telefono'],
                'no_boleta' => $datos['no_boleta'],
                'semestre_actual' => $datos['semestre_actual'],
                'carrera_id' => $datos['carrera_id'],
            ]
        );

        return $this->bd->ultimoId();
    }

    public function existeBoleta(string $boleta, int $exceptoId = 0): bool
    {
        return (bool) $this->bd->consultarValor(
            'SELECT EXISTS (SELECT 1 FROM perfiles_estudiante WHERE no_boleta = :boleta AND id <> :id)',
            ['boleta' => $boleta, 'id' => $exceptoId]
        );
    }

    public function perfil(int $estudianteId): ?array
    {
        return $this->bd->consultarFila(
            'SELECT t.*,
                    ROUND(((t.tiene_telefono::int + t.tiene_boleta::int + t.tiene_resumen::int + t.tiene_foto::int
                           + t.tiene_habilidades::int + t.tiene_tecnologias::int + t.tiene_certificaciones::int) / 7.0 * 100)) AS completitud,
                    CASE
                        WHEN NOT t.tiene_habilidades THEN \'Agrega tus habilidades para calcular tu afinidad.\'
                        WHEN NOT t.tiene_tecnologias THEN \'Agrega las tecnologías que dominas para mejorar tu afinidad.\'
                        WHEN NOT t.tiene_resumen THEN \'Escribe un resumen profesional para presentarte con las empresas.\'
                        WHEN NOT t.tiene_certificaciones THEN \'Agrega una certificación para respaldar tu perfil.\'
                        WHEN NOT t.tiene_telefono THEN \'Agrega un teléfono de contacto.\'
                        WHEN NOT t.tiene_boleta THEN \'Agrega tu número de boleta.\'
                        WHEN NOT t.tiene_foto THEN \'Agrega una fotografía de perfil.\'
                    END AS sugerencia
               FROM (
                    SELECT pe.id, pe.usuario_id, pe.nombre, pe.apellidos, pe.fecha_nacimiento, pe.sexo, pe.telefono,
                           pe.no_boleta, pe.semestre_actual, pe.resumen_profesional,
                           EXTRACT(YEAR FROM AGE(CURRENT_DATE, pe.fecha_nacimiento))::int AS edad,
                           u.correo, u.foto_url,
                           ua.nombre AS nombre_unidad, ua.siglas AS siglas_unidad,
                           c.nombre AS nombre_carrera, ac.nombre AS nombre_area,
                           (pe.telefono IS NOT NULL AND pe.telefono <> \'\') AS tiene_telefono,
                           (pe.no_boleta IS NOT NULL AND pe.no_boleta <> \'\') AS tiene_boleta,
                           (pe.resumen_profesional IS NOT NULL AND pe.resumen_profesional <> \'\') AS tiene_resumen,
                           (u.foto_url IS NOT NULL) AS tiene_foto,
                           EXISTS (SELECT 1 FROM estudiante_habilidades eh WHERE eh.estudiante_id = pe.id) AS tiene_habilidades,
                           EXISTS (SELECT 1 FROM estudiante_tecnologias et WHERE et.estudiante_id = pe.id) AS tiene_tecnologias,
                           EXISTS (SELECT 1 FROM certificaciones_estudiante ce WHERE ce.estudiante_id = pe.id) AS tiene_certificaciones
                      FROM perfiles_estudiante pe
                      JOIN usuarios u ON u.id = pe.usuario_id
                      JOIN unidades_academicas ua ON ua.id = pe.unidad_id
                      JOIN carreras c ON c.id = pe.carrera_id
                      JOIN areas_conocimiento ac ON ac.id = c.area_id
                     WHERE pe.id = :id
               ) AS t',
            ['id' => $estudianteId]
        );
    }

    public function habilidades(int $estudianteId): array
    {
        return $this->bd->consultar(
            'SELECT ch.id, ch.nombre, eh.nivel_dominio
               FROM estudiante_habilidades eh
               JOIN catalogo_habilidades ch ON ch.id = eh.habilidad_id
              WHERE eh.estudiante_id = :id
              ORDER BY eh.nivel_dominio DESC, ch.nombre',
            ['id' => $estudianteId]
        );
    }

    public function tecnologias(int $estudianteId): array
    {
        return $this->bd->consultar(
            'SELECT ct.id, ct.nombre, ct.categoria
               FROM estudiante_tecnologias et
               JOIN catalogo_tecnologias ct ON ct.id = et.tecnologia_id
              WHERE et.estudiante_id = :id
              ORDER BY ct.categoria, ct.nombre',
            ['id' => $estudianteId]
        );
    }

    public function certificaciones(int $estudianteId): array
    {
        return $this->bd->consultar(
            'SELECT id, titulo, institucion_emisora, fecha_emision, archivo_url
               FROM certificaciones_estudiante
              WHERE estudiante_id = :id
              ORDER BY fecha_emision IS NULL, fecha_emision DESC, id DESC',
            ['id' => $estudianteId]
        );
    }

    public function certificacionesDe(array $estudianteIds): array
    {
        if ($estudianteIds === []) {
            return [];
        }

        [$marcadores, $parametros] = Conexion::marcadores('e', $estudianteIds);

        return self::agrupar($this->bd->consultar(
            "SELECT id, estudiante_id, titulo, institucion_emisora, archivo_url
               FROM certificaciones_estudiante
              WHERE estudiante_id IN ({$marcadores})
              ORDER BY fecha_emision DESC",
            $parametros
        ), 'estudiante_id');
    }

    public function actualizarDatos(int $estudianteId, array $datos): void
    {
        $this->bd->ejecutar(
            'UPDATE perfiles_estudiante
                SET telefono = :telefono, no_boleta = :no_boleta, semestre_actual = :semestre_actual,
                    resumen_profesional = :resumen_profesional
              WHERE id = :id',
            [
                'telefono' => $datos['telefono'],
                'no_boleta' => $datos['no_boleta'],
                'semestre_actual' => $datos['semestre_actual'],
                'resumen_profesional' => $datos['resumen_profesional'],
                'id' => $estudianteId,
            ]
        );
    }

    public function guardarHabilidad(int $estudianteId, int $habilidadId, int $nivel): int
    {
        return $this->bd->ejecutar(
            'INSERT INTO estudiante_habilidades (estudiante_id, habilidad_id, nivel_dominio)
            SELECT CAST(:estudiante_id AS bigint), id, CAST(:nivel AS smallint) FROM catalogo_habilidades WHERE id = :habilidad_id AND activo = 1
            ON CONFLICT (estudiante_id, habilidad_id) DO UPDATE SET nivel_dominio = EXCLUDED.nivel_dominio',
            ['estudiante_id' => $estudianteId, 'nivel' => $nivel, 'habilidad_id' => $habilidadId]
        );
    }

    public function quitarHabilidad(int $estudianteId, int $habilidadId): int
    {
        return $this->bd->ejecutar(
            'DELETE FROM estudiante_habilidades WHERE estudiante_id = :estudiante_id AND habilidad_id = :habilidad_id',
            ['estudiante_id' => $estudianteId, 'habilidad_id' => $habilidadId]
        );
    }

    public function reemplazarTecnologias(int $estudianteId, array $tecnologias): void
    {
        $this->bd->transaccion(function (Conexion $bd) use ($estudianteId, $tecnologias): void {
            $bd->ejecutar('DELETE FROM estudiante_tecnologias WHERE estudiante_id = :id', ['id' => $estudianteId]);

            if ($tecnologias === []) {
                return;
            }

            [$marcadores, $parametros] = Conexion::marcadores('t', $tecnologias);
            $bd->ejecutar(
                "INSERT INTO estudiante_tecnologias (estudiante_id, tecnologia_id)
                 SELECT CAST(:estudiante_id AS bigint), id FROM catalogo_tecnologias WHERE activo = 1 AND id IN ({$marcadores})",
                ['estudiante_id' => $estudianteId] + $parametros
            );
        });
    }

    public function agregarCertificacion(int $estudianteId, array $datos): void
    {
        $this->bd->ejecutar(
            'INSERT INTO certificaciones_estudiante (estudiante_id, titulo, institucion_emisora, fecha_emision, archivo_url)
             VALUES (:estudiante_id, :titulo, :institucion_emisora, :fecha_emision, :archivo_url)',
            ['estudiante_id' => $estudianteId] + $datos
        );
    }

    public function quitarCertificacion(int $estudianteId, int $certificacionId): ?string
    {
        $archivo = $this->bd->consultarValor(
            'SELECT archivo_url FROM certificaciones_estudiante WHERE id = :id AND estudiante_id = :estudiante_id',
            ['id' => $certificacionId, 'estudiante_id' => $estudianteId]
        );

        if ($archivo === null) {
            return null;
        }

        $this->bd->ejecutar('DELETE FROM certificaciones_estudiante WHERE id = :id', ['id' => $certificacionId]);

        return $archivo;
    }
}
