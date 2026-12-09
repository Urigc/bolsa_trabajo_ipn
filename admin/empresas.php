<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\AdministracionRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ADMIN);
$administracion = new AdministracionRepositorio();

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());
    $empresaId = $validador->entero('empresa_id', 'La empresa', 1, PHP_INT_MAX);
    $valor = $validador->opcion('valor', 'El valor', ['0', '1']) === '1';

    if ($validador->valido()) {
        $mensaje = match (Peticion::accion()) {
            'validar' => $administracion->cambiarValidacion($empresaId, $valor) === 1
                ? ($valor ? 'Validaste la empresa. Ya puede publicar vacantes.' : 'Retiraste la validación de la empresa.')
                : '',
            'activar' => $administracion->cambiarActivoEmpresa($empresaId, $valor) === 1
                ? ($valor ? 'Reactivaste la cuenta de la empresa.' : 'Suspendiste la cuenta. Sus vacantes dejan de aparecer en el feed.')
                : '',
            default => '',
        };

        if ($mensaje !== '') {
            Sesion::avisar($mensaje);
        }
    }

    Ruta::volver();
}

$busqueda = Peticion::texto('q');
$estado = Peticion::opcion('estado', ['pendientes', 'validadas', 'suspendidas']);

Vista::pagina('admin/empresas', [
    'cuenta' => $cuenta,
    'busqueda' => $busqueda,
    'estado' => $estado,
    'conteos' => $administracion->conteosEmpresas(),
    'empresas' => $administracion->empresas($busqueda, $estado),
]);
