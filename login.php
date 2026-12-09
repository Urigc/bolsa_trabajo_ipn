<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Servicios\AutenticacionServicio;
use NexoTalento\Validacion\Validador;

require __DIR__ . '/app/arranque.php';

Acceso::redirigirSiAutenticado();

$tipo = Peticion::opcion('tipo', ['estudiante', 'empresa'], 'estudiante');
$errores = [];
$valores = [];

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());
    $correo = $validador->correo('correo', 'El correo electrónico');
    $contrasena = $validador->texto('password', 'La contraseña', 72);
    $valores = ['correo' => $correo];

    if ($validador->valido()) {
        $error = (new AutenticacionServicio())->iniciarSesion($correo, $contrasena);

        if ($error === null) {
            Ruta::redirigir(Acceso::inicio(Sesion::cuenta()['rol']));
        }

        $validador->agregarError($error);
    }

    $errores = $validador->errores();
}

Vista::pagina('publico/login', [
    'tipo' => $tipo,
    'errores' => $errores,
    'valores' => $valores,
]);
