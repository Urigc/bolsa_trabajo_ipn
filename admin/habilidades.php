<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Configuracion;
use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\CatalogoRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ADMIN);
$catalogo = new CatalogoRepositorio();
$areas = $catalogo->areas();
$errores = [];
$valores = [];
$dialogo = '';
$editarId = Peticion::entero('editar') ?: null;

if ($editarId !== null) {
    $valores = $catalogo->habilidad($editarId) ?? [];
    $dialogo = $valores === [] ? '' : 'editar';
}

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());

    if (Peticion::accion() === 'cambiar-activo') {
        $habilidadId = $validador->entero('habilidad_id', 'La habilidad', 1, PHP_INT_MAX);
        $activo = $validador->opcion('activo', 'El estado', ['0', '1']);

        if ($validador->valido() && $catalogo->cambiarActivoHabilidad($habilidadId, $activo === '1') === 1) {
            Sesion::avisar($activo === '1' ? 'Activaste la habilidad.' : 'Desactivaste la habilidad. Los perfiles y vacantes que ya la usan la conservan.');
        }

        Ruta::volver();
    }

    $habilidadId = $validador->entero('habilidad_id', 'La habilidad', 1, PHP_INT_MAX, false);
    $datos = [
        'nombre' => $validador->texto('nombre', 'El nombre de la habilidad', 150, true, 3),
        'area_id' => $validador->opcion('area_id', 'El área del conocimiento', array_column($areas, 'id')),
        'descripcion' => $validador->texto('descripcion', 'La descripción', 1000, false),
    ];

    if ($validador->valido() && $catalogo->existeHabilidad($datos['nombre'], $habilidadId ?? 0)) {
        $validador->agregarError('Ya existe una habilidad con ese nombre en el catálogo.');
    }

    if ($validador->valido()) {
        $datos['area_id'] = (int) $datos['area_id'];
        $catalogo->guardarHabilidad($datos, $habilidadId);
        Sesion::avisar($habilidadId === null ? 'Agregamos la habilidad al catálogo.' : 'Guardamos los cambios de la habilidad.');
        Ruta::volver();
    }

    $errores = $validador->errores();
    $valores = $datos + ['id' => $habilidadId];
    $dialogo = $habilidadId === null ? 'nueva' : 'editar';
}

$areaId = Peticion::entero('area');
$porPagina = Configuracion::obtener('aplicacion.por_pagina');
$pagina = max(1, Peticion::entero('pagina', 1));
$cobertura = $catalogo->coberturaAreas();
$resultado = $catalogo->habilidadesAdministracion($areaId, $porPagina, ($pagina - 1) * $porPagina);

Vista::pagina('admin/habilidades', [
    'cuenta' => $cuenta,
    'modales' => true,
    'areas' => $areas,
    'areaId' => $areaId,
    'cobertura' => $cobertura,
    'totalCatalogo' => array_sum(array_column($cobertura, 'total')),
    'minimo' => Configuracion::obtener('aplicacion.minimo_habilidades_area'),
    'habilidades' => $resultado['filas'],
    'total' => $resultado['total'],
    'pagina' => $pagina,
    'paginas' => (int) ceil($resultado['total'] / $porPagina),
    'errores' => $errores,
    'valores' => $valores,
    'dialogo' => $dialogo,
]);
