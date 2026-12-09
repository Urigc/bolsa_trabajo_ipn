<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Configuracion;
use NexoTalento\Nucleo\ManejadorErrores;
use NexoTalento\Seguridad\Sesion;

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'NexoTalento\\';

    if (!str_starts_with($clase, $prefijo)) {
        return;
    }

    $archivo = __DIR__ . '/src/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';

    if (is_file($archivo)) {
        require $archivo;
    }
});

require __DIR__ . '/conexion.php';
require __DIR__ . '/funciones.php';

Configuracion::cargar(__DIR__ . '/configuracion.php');
date_default_timezone_set(Configuracion::obtener('aplicacion.zona_horaria'));
ManejadorErrores::registrar(Configuracion::obtener('aplicacion.depuracion'));
Sesion::iniciar();
