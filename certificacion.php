<?php

declare(strict_types=1);

use NexoTalento\Datos\Conexion;
use NexoTalento\Nucleo\Peticion;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Servicios\ArchivoServicio;

require __DIR__ . '/app/arranque.php';

$cuenta = Acceso::exigir(Sesion::cuenta()['rol'] ?? '');

$certificacion = Conexion::obtener()->consultarFila(
    'SELECT estudiante_id, archivo_url FROM certificaciones_estudiante WHERE id = :id',
    ['id' => Peticion::entero('id')]
);

$permitido = $certificacion !== null
    && ($cuenta['rol'] !== Acceso::ESTUDIANTE || (int) $cuenta['perfil_id'] === (int) $certificacion['estudiante_id']);

$destino = $permitido ? (new ArchivoServicio())->urlFirmada($certificacion['archivo_url']) : '';

if ($destino === '') {
    http_response_code(404);
    exit('Documento no disponible.');
}

header('Cache-Control: no-store');
header('Location: ' . $destino, true, 302);
exit;
