<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Seguridad\Sesion;

require __DIR__ . '/app/arranque.php';

if (Peticion::esPost()) {
    Peticion::exigirToken();
    Sesion::cerrar();
    Sesion::avisar('Cerraste tu sesión.');
}

Ruta::redirigir('login.php');
