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

$archivo = $permitido ? (new ArchivoServicio())->descargar($certificacion['archivo_url']) : null;

if ($archivo === null) {
    http_response_code(404);
    exit('Documento no disponible.');
}

header('Content-Type: ' . $archivo['tipo']);
header('Content-Length: ' . strlen($archivo['cuerpo']));
header('Content-Disposition: inline; filename="certificacion"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $archivo['cuerpo'];
exit;
