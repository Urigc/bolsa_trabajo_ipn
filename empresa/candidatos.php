<?php

declare(strict_types=1);

use NexoTalento\Datos\Conexion;
use NexoTalento\Nucleo\Configuracion;
use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Presentacion\Etiquetas;
use NexoTalento\Repositorios\EstudianteRepositorio;
use NexoTalento\Repositorios\PostulacionRepositorio;
use NexoTalento\Repositorios\VacanteRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::EMPRESA);
$empresaId = $cuenta['perfil_id'];
$vacante = (new VacanteRepositorio())->deEmpresaPorId(Peticion::entero('vacante'), $empresaId);

if ($vacante === null) {
    Sesion::avisar('La vacante que buscas no existe o pertenece a otra empresa.', 'error');
    Ruta::redirigir('empresa/vacantes.php');
}

$postulaciones = new PostulacionRepositorio();

if (Peticion::esPost() && Peticion::accion() === 'cambiar-estatus') {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());
    $postulacionId = $validador->entero('postulacion_id', 'La postulación', 1, PHP_INT_MAX);
    $estatus = $validador->opcion('estatus', 'El nuevo estatus', array_keys(Etiquetas::ESTATUS_EDITABLES));

    if (!$validador->valido()) {
        Sesion::avisar(implode(' ', $validador->errores()), 'error');
        Ruta::volver();
    }

    try {
        $cambios = $postulaciones->cambiarEstatus($postulacionId, $empresaId, $estatus);
        Sesion::avisar(
            $cambios === 1 ? 'Actualizamos el estatus. El estudiante ya lo ve en su panel.' : 'La postulación ya tenía ese estatus o no se puede modificar.',
            $cambios === 1 ? 'exito' : 'error'
        );
    } catch (PDOException $error) {
        if (!Conexion::esReglaNegocio($error)) {
            throw $error;
        }

        Sesion::avisar(Conexion::mensajeError($error), 'error');
    }

    Ruta::volver();
}

$vista = Peticion::opcion('estatus', [...array_keys(Etiquetas::ESTATUS_EDITABLES), 'ENVIADA', 'sugeridos']);
$candidatos = $vista === 'sugeridos'
    ? $postulaciones->sugeridos($vacante['id'], $empresaId, Configuracion::obtener('aplicacion.umbral_sugeridos'), 30)
    : $postulaciones->postulantes($vacante['id'], $empresaId, $vista);

$estudiantes = array_column($candidatos, 'estudiante_id');

Vista::pagina('empresa/candidatos', [
    'cuenta' => $cuenta,
    'modales' => true,
    'vacante' => $vacante,
    'vista' => $vista,
    'resumen' => $postulaciones->resumenVacante($vacante['id'], $empresaId),
    'candidatos' => $candidatos,
    'requisitos' => $postulaciones->requisitosDeEstudiantes($vacante['id'], $estudiantes),
    'certificaciones' => (new EstudianteRepositorio())->certificacionesDe($estudiantes),
    'umbral' => Configuracion::obtener('aplicacion.umbral_sugeridos'),
]);
