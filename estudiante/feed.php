<?php

declare(strict_types=1);

use NexoTalento\Datos\Conexion;
use NexoTalento\Nucleo\Configuracion;
use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Presentacion\Etiquetas;
use NexoTalento\Repositorios\CatalogoRepositorio;
use NexoTalento\Repositorios\PostulacionRepositorio;
use NexoTalento\Repositorios\VacanteRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ESTUDIANTE);

if (Peticion::esPost() && Peticion::accion() === 'postular') {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());
    $vacanteId = $validador->entero('vacante_id', 'La vacante', 1, PHP_INT_MAX);
    $nota = $validador->texto('nota_estudiante', 'La nota de presentación', 2000, false);

    if (!$validador->valido()) {
        Sesion::avisar(implode(' ', $validador->errores()), 'error');
        Ruta::volver();
    }

    try {
        $creadas = (new PostulacionRepositorio())->crear($cuenta['perfil_id'], $vacanteId, $nota);
        Sesion::avisar(
            $creadas === 1
                ? 'Enviamos tu postulación. Puedes darle seguimiento en Mis postulaciones.'
                : 'No cumples el semestre mínimo que pide esta vacante.',
            $creadas === 1 ? 'exito' : 'error'
        );
    } catch (PDOException $error) {
        if (Conexion::esDuplicado($error)) {
            Sesion::avisar('Ya te habías postulado a esta vacante.', 'error');
        } elseif (Conexion::esReglaNegocio($error)) {
            Sesion::avisar(Conexion::mensajeError($error), 'error');
        } else {
            throw $error;
        }
    }

    Ruta::volver();
}

$filtros = [
    'q' => Peticion::texto('q'),
    'area_id' => max(0, Peticion::entero('area_id')),
    'modalidad' => Peticion::opciones('modalidad', array_keys(Etiquetas::MODALIDADES)),
    'jornada' => Peticion::opciones('jornada', array_keys(Etiquetas::JORNADAS)),
    'sueldo_min' => max(0, Peticion::entero('sueldo_min')),
    'sueldo_max' => max(0, Peticion::entero('sueldo_max')),
    'solo_elegibles' => Peticion::texto('solo_elegibles') === '1',
    'solo_mi_area' => Peticion::texto('solo_mi_area') === '1',
    'ocultar_postuladas' => Peticion::texto('ocultar_postuladas') === '1',
    'orden' => Peticion::opcion('orden', ['afinidad', 'recientes', 'sueldo'], 'afinidad'),
];

$porPagina = Configuracion::obtener('aplicacion.por_pagina');
$pagina = max(1, Peticion::entero('pagina', 1));
$vacantes = new VacanteRepositorio();
$resultado = $vacantes->feed($cuenta['perfil_id'], $filtros, $porPagina, ($pagina - 1) * $porPagina);

Vista::pagina('estudiante/feed', [
    'cuenta' => $cuenta,
    'modales' => true,
    'filtros' => $filtros,
    'areas' => (new CatalogoRepositorio())->areas(),
    'vacantes' => $resultado['filas'],
    'total' => $resultado['total'],
    'requisitos' => $vacantes->requisitosParaEstudiante($cuenta['perfil_id'], array_column($resultado['filas'], 'vacante_id')),
    'pagina' => $pagina,
    'paginas' => (int) ceil($resultado['total'] / $porPagina),
    'parametros' => array_filter([
        'q' => $filtros['q'],
        'area_id' => $filtros['area_id'] ?: null,
        'modalidad' => $filtros['modalidad'],
        'jornada' => $filtros['jornada'],
        'sueldo_min' => $filtros['sueldo_min'] ?: null,
        'sueldo_max' => $filtros['sueldo_max'] ?: null,
        'solo_elegibles' => $filtros['solo_elegibles'] ? '1' : null,
        'solo_mi_area' => $filtros['solo_mi_area'] ? '1' : null,
        'ocultar_postuladas' => $filtros['ocultar_postuladas'] ? '1' : null,
        'orden' => $filtros['orden'] === 'afinidad' ? null : $filtros['orden'],
    ]),
]);
