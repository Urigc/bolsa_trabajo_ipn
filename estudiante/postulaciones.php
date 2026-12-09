<?php

declare(strict_types=1);

use NexoTalento\Datos\Conexion;
use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\PostulacionRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ESTUDIANTE);
$postulaciones = new PostulacionRepositorio();

if (Peticion::esPost() && Peticion::accion() === 'retirar') {
    Peticion::exigirToken();

    $postulacionId = (new Validador(Peticion::datos()))->entero('postulacion_id', 'La postulación', 1, PHP_INT_MAX);

    try {
        $retiradas = $postulacionId === null ? 0 : $postulaciones->retirar($postulacionId, $cuenta['perfil_id']);
        Sesion::avisar(
            $retiradas === 1 ? 'Retiraste tu postulación.' : 'Esta postulación ya no se puede retirar.',
            $retiradas === 1 ? 'exito' : 'error'
        );
    } catch (PDOException $error) {
        if (!Conexion::esReglaNegocio($error)) {
            throw $error;
        }

        Sesion::avisar(Conexion::mensajeError($error), 'error');
    }

    Ruta::volver();
}

$grupo = Peticion::opcion('estatus', ['en_proceso', 'finalizadas']);

Vista::pagina('estudiante/postulaciones', [
    'cuenta' => $cuenta,
    'modales' => true,
    'grupo' => $grupo,
    'conteos' => $postulaciones->conteosEstudiante($cuenta['perfil_id']),
    'postulaciones' => $postulaciones->deEstudiante($cuenta['perfil_id'], match ($grupo) {
        'en_proceso' => PostulacionRepositorio::EN_PROCESO,
        'finalizadas' => PostulacionRepositorio::FINALIZADAS,
        default => [],
    }),
]);
