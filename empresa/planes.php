<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\AcademicoRepositorio;
use NexoTalento\Seguridad\Acceso;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::EMPRESA);
$academico = new AcademicoRepositorio();
$unidades = $academico->directorioUnidades();
$unidadId = Peticion::entero('unidad');

if (!in_array($unidadId, array_column($unidades, 'id'), true)) {
    $unidadId = (int) ($unidades[0]['id'] ?? 0);
}

$unidad = $unidadId === 0 ? null : $academico->unidad($unidadId);

Vista::pagina('empresa/planes', [
    'cuenta' => $cuenta,
    'unidades' => $unidades,
    'unidad' => $unidad,
    'carreras' => $unidad === null ? [] : $academico->carrerasDeUnidad($unidadId, true),
]);
