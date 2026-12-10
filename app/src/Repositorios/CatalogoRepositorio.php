<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

final class CatalogoRepositorio extends Repositorio
{
    public function areas(): array
    {
        return $this->bd->consultar('SELECT id, nombre, clave FROM areas_conocimiento ORDER BY id');
    }

    public function habilidadesPorArea(): array
    {
        return self::agrupar($this->bd->consultar(
            'SELECT ch.id, ch.nombre, ac.nombre AS nombre_area
               FROM catalogo_habilidades ch
               JOIN areas_conocimiento ac ON ac.id = ch.area_id
              WHERE ch.activo
              ORDER BY ac.id, ch.nombre'
        ), 'nombre_area');
    }

    public function tecnologiasPorCategoria(): array
    {
        return self::agrupar($this->bd->consultar(
            "SELECT id, nombre, COALESCE(categoria, 'Otras') AS categoria
               FROM catalogo_tecnologias
              WHERE activo
              ORDER BY categoria IS NULL, categoria, nombre"
        ), 'categoria');
    }

    public function coberturaAreas(): array
    {
        return $this->bd->consultar(
            'SELECT 
                ac.id, 
                ac.nombre, 
                COUNT(*) FILTER (WHERE ch.activo) AS activas, 
                COUNT(ch.id) AS total
            FROM areas_conocimiento ac
            LEFT JOIN catalogo_habilidades ch ON ch.area_id = ac.id
            GROUP BY ac.id, ac.nombre
            ORDER BY ac.id'
        );
    }

    public function habilidadesAdministracion(int $areaId, int $limite, int $desplazamiento): array
    {
        $filtro = $areaId > 0 ? 'WHERE ch.area_id = :area_id' : '';
        $parametros = $areaId > 0 ? ['area_id' => $areaId] : [];

        return [
            'total' => (int) $this->bd->consultarValor("SELECT COUNT(*) FROM catalogo_habilidades ch {$filtro}", $parametros),
            'filas' => $this->bd->consultar(
                "SELECT ch.id, ch.nombre, ch.descripcion, ch.activo, ac.nombre AS nombre_area,
                        (SELECT COUNT(*) FROM estudiante_habilidades eh WHERE eh.habilidad_id = ch.id) AS estudiantes,
                        (SELECT COUNT(*) FROM vacante_habilidades vh WHERE vh.habilidad_id = ch.id) AS vacantes
                   FROM catalogo_habilidades ch
                   JOIN areas_conocimiento ac ON ac.id = ch.area_id
                   {$filtro}
                  ORDER BY ch.activo DESC, estudiantes DESC, ch.nombre
                  LIMIT :limite OFFSET :desplazamiento",
                $parametros + ['limite' => $limite, 'desplazamiento' => $desplazamiento]
            ),
        ];
    }

    public function habilidad(int $habilidadId): ?array
    {
        return $this->bd->consultarFila(
            'SELECT id, area_id, nombre, descripcion, activo FROM catalogo_habilidades WHERE id = :id',
            ['id' => $habilidadId]
        );
    }

    public function existeHabilidad(string $nombre, int $exceptoId): bool
    {
        return (bool) $this->bd->consultarValor(
            'SELECT EXISTS (SELECT 1 FROM catalogo_habilidades WHERE nombre = :nombre AND id <> :id)',
            ['nombre' => $nombre, 'id' => $exceptoId]
        );
    }

    public function guardarHabilidad(array $datos, ?int $habilidadId): void
    {
        if ($habilidadId === null) {
            $this->bd->ejecutar(
                'INSERT INTO catalogo_habilidades (area_id, nombre, descripcion) VALUES (:area_id, :nombre, :descripcion)',
                $datos
            );

            return;
        }

        $this->bd->ejecutar(
            'UPDATE catalogo_habilidades SET area_id = :area_id, nombre = :nombre, descripcion = :descripcion WHERE id = :id',
            $datos + ['id' => $habilidadId]
        );
    }

    public function cambiarActivoHabilidad(int $habilidadId, bool $activo): int
    {
        return $this->bd->ejecutar(
            'UPDATE catalogo_habilidades SET activo = :activo WHERE id = :id',
            ['activo' => (int) $activo, 'id' => $habilidadId]
        );
    }
}
