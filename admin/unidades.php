<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\AcademicoRepositorio;
use NexoTalento\Repositorios\AdministracionRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ADMIN);
$academico = new AcademicoRepositorio();
$errores = [];
$valores = [];
$editarId = Peticion::entero('editar') ?: null;
$dialogo = '';

if ($editarId !== null) {
    $valores = $academico->unidad($editarId) ?? [];
    $dialogo = $valores === [] ? '' : 'editar';
}

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $entrada = Peticion::datos();
    $entrada['siglas'] = mb_strtoupper(trim((string) ($entrada['siglas'] ?? '')));
    $validador = new Validador($entrada);

    if (Peticion::accion() === 'cambiar-activo') {
        $unidadId = $validador->entero('unidad_id', 'La unidad', 1, PHP_INT_MAX);
        $activo = $validador->opcion('activo', 'El estado', ['0', '1']);

        if ($validador->valido() && $academico->cambiarActivoUnidad($unidadId, $activo === '1') === 1) {
            Sesion::avisar($activo === '1' ? 'Activaste la unidad académica.' : 'Desactivaste la unidad. Sus carreras dejan de ofrecerse en el registro.');
        }

        Ruta::volver();
    }

    $unidadId = $validador->entero('unidad_id', 'La unidad', 1, PHP_INT_MAX, false);
    $datos = [
        'nombre' => $validador->texto('nombre', 'El nombre oficial', 150),
        'siglas' => $validador->patron('siglas', 'Las siglas', '/^[A-ZÁÉÍÓÚÑ0-9-]{2,10}$/u', 'de 2 a 10 letras mayúsculas', 10),
        'anio_fundacion' => $validador->entero('anio_fundacion', 'El año de fundación', 1800, (int) date('Y'), false),
        'ubicacion' => $validador->texto('ubicacion', 'La ubicación', 255, false),
        'descripcion' => $validador->texto('descripcion', 'La descripción', 2000, false),
    ];

    if ($validador->valido() && $academico->existeUnidad($datos['nombre'], $datos['siglas'], $unidadId ?? 0)) {
        $validador->agregarError('Ya existe una unidad con ese nombre o esas siglas.');
    }

    if ($validador->valido()) {
        $academico->guardarUnidad($datos, $unidadId);
        Sesion::avisar($unidadId === null ? 'Registramos la unidad académica. Agrega sus carreras para que aparezca en el registro.' : 'Guardamos los cambios de la unidad.');
        Ruta::redirigir('admin/unidades.php');
    }

    $errores = $validador->errores();
    $valores = $datos + ['id' => $unidadId];
    $dialogo = $unidadId === null ? 'nueva' : 'editar';
}

$busqueda = Peticion::texto('q');
$activo = Peticion::opcion('activo', ['0', '1']);

Vista::pagina('admin/unidades', [
    'cuenta' => $cuenta,
    'modales' => true,
    'resumen' => (new AdministracionRepositorio())->resumen(),
    'unidades' => $academico->unidadesAdministracion($busqueda, $activo),
    'busqueda' => $busqueda,
    'activo' => $activo,
    'errores' => $errores,
    'valores' => $valores,
    'dialogo' => $dialogo,
]);
