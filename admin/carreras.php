<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\AcademicoRepositorio;
use NexoTalento\Repositorios\CatalogoRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ADMIN);
$academico = new AcademicoRepositorio();
$unidad = $academico->unidad(Peticion::entero('unidad') ?: $academico->primeraUnidad(false));

if ($unidad === null) {
    Sesion::avisar('Registra primero una unidad académica para administrar sus carreras.', 'error');
    Ruta::redirigir('admin/unidades.php');
}

$unidadId = (int) $unidad['id'];
$areas = (new CatalogoRepositorio())->areas();
$errores = [];
$valores = [];
$dialogo = '';
$editarId = Peticion::entero('editar') ?: null;

if ($editarId !== null) {
    $valores = $academico->carrera($editarId, $unidadId) ?? [];
    $dialogo = $valores === [] ? '' : 'editar';
}

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());

    if (Peticion::accion() === 'cambiar-activo') {
        $carreraId = $validador->entero('carrera_id', 'La carrera', 1, PHP_INT_MAX);
        $activo = $validador->opcion('activo', 'El estado', ['0', '1']);

        if ($validador->valido() && $academico->cambiarActivoCarrera($carreraId, $unidadId, $activo === '1') === 1) {
            Sesion::avisar($activo === '1' ? 'Activaste la carrera.' : 'Desactivaste la carrera. Ya no se ofrece en el registro de estudiantes.');
        }

        Ruta::volver();
    }

    $carreraId = $validador->entero('carrera_id', 'La carrera', 1, PHP_INT_MAX, false);
    $datos = [
        'nombre' => $validador->texto('nombre', 'El nombre oficial', 150),
        'area_id' => $validador->opcion('area_id', 'El área del conocimiento', array_column($areas, 'id')),
        'perfil_ingreso' => $validador->texto('perfil_ingreso', 'El perfil de ingreso', 3000),
        'perfil_egreso' => $validador->texto('perfil_egreso', 'El perfil de egreso', 3000),
        'plan_estudios_url' => $validador->url('plan_estudios_url', 'El enlace al plan de estudios', 500),
    ];

    if ($validador->valido() && $academico->existeCarrera($unidadId, $datos['nombre'], $carreraId ?? 0)) {
        $validador->agregarError('Esta unidad ya tiene una carrera con ese nombre.');
    }

    if ($validador->valido()) {
        $datos['area_id'] = (int) $datos['area_id'];
        $academico->guardarCarrera($unidadId, $datos, $carreraId);
        Sesion::avisar($carreraId === null ? 'Agregamos la carrera. Ya se ofrece en el registro de estudiantes.' : 'Guardamos los cambios de la carrera.');
        Ruta::redirigir('admin/carreras.php?unidad=' . $unidadId);
    }

    $errores = $validador->errores();
    $valores = $datos + ['id' => $carreraId];
    $dialogo = $carreraId === null ? 'nueva' : 'editar';
}

Vista::pagina('admin/carreras', [
    'cuenta' => $cuenta,
    'modales' => true,
    'unidad' => $unidad,
    'unidades' => $academico->unidadesAdministracion('', ''),
    'areas' => $areas,
    'resumen' => $academico->resumenUnidad($unidadId),
    'carreras' => $academico->carrerasDeUnidad($unidadId, false),
    'errores' => $errores,
    'valores' => $valores,
    'dialogo' => $dialogo,
]);
