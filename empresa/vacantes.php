<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\EmpresaRepositorio;
use NexoTalento\Repositorios\VacanteRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::EMPRESA);
$vacantes = new VacanteRepositorio();

if (Peticion::esPost() && Peticion::accion() === 'cambiar-estado') {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());
    $vacanteId = $validador->entero('vacante_id', 'La vacante', 1, PHP_INT_MAX);
    $estado = $validador->opcion('estado', 'El estado', ['ABIERTA', 'PAUSADA', 'CERRADA']);

    $cambios = $validador->valido() ? $vacantes->cambiarEstado($vacanteId, $cuenta['perfil_id'], $estado) : 0;
    Sesion::avisar(
        match (true) {
            $cambios === 0 => 'No fue posible cambiar el estado de la vacante.',
            $estado === 'CERRADA' => 'Cerraste la vacante. El historial de postulaciones se conserva.',
            $estado === 'PAUSADA' => 'Pausaste la vacante. Ya no aparece en el feed de los estudiantes.',
            default => 'Reactivaste la vacante. Vuelve a aparecer en el feed.',
        },
        $cambios === 0 ? 'error' : 'exito'
    );
    Ruta::volver();
}

$estado = Peticion::opcion('estado', ['ABIERTA', 'PAUSADA', 'CERRADA']);

Vista::pagina('empresa/vacantes', [
    'cuenta' => $cuenta,
    'modales' => true,
    'estado' => $estado,
    'resumen' => (new EmpresaRepositorio())->resumen($cuenta['perfil_id']),
    'conteos' => $vacantes->conteosPorEstado($cuenta['perfil_id']),
    'vacantes' => $vacantes->deEmpresa($cuenta['perfil_id'], $estado),
]);
