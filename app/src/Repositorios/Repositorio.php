<?php

declare(strict_types=1);

namespace NexoTalento\Repositorios;

use NexoTalento\Datos\Conexion;

abstract class Repositorio
{
    protected readonly Conexion $bd;

    public function __construct(?Conexion $conexion = null)
    {
        $this->bd = $conexion ?? Conexion::obtener();
    }

    protected static function patronBusqueda(string $texto): string
    {
        return '%' . addcslashes($texto, '\\%_') . '%';
    }

    protected static function agrupar(array $filas, string $clave): array
    {
        $grupos = [];

        foreach ($filas as $fila) {
            $grupos[$fila[$clave]][] = $fila;
        }

        return $grupos;
    }
}
