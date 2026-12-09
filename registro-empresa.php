<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Presentacion\Etiquetas;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Servicios\RegistroServicio;
use NexoTalento\Validacion\Validador;

require __DIR__ . '/app/arranque.php';

Acceso::redirigirSiAutenticado();

$errores = [];
$valores = [];

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $entrada = Peticion::datos();
    $entrada['rfc'] = mb_strtoupper(trim((string) ($entrada['rfc'] ?? '')));
    $validador = new Validador($entrada);
    $datos = [
        'correo' => $validador->correo('correo', 'El correo corporativo'),
        'contrasena' => $validador->contrasena('password', 'password_confirmacion'),
        'nombre_comercial' => $validador->texto('nombre_comercial', 'El nombre comercial', 150),
        'razon_social' => $validador->texto('razon_social', 'La razón social', 150),
        'rfc' => $validador->patron('rfc', 'El RFC', '/^[A-ZÑ&]{3}[0-9]{6}[A-Z0-9]{3}$/u', 'de persona moral (12 caracteres)', 12),
        'sector_giro' => $validador->opcion('sector_giro', 'El giro o sector', Etiquetas::SECTORES),
        'tamano_empresa' => $validador->opcion('tamano_empresa', 'El tamaño de la empresa', array_keys(Etiquetas::TAMANOS_EMPRESA)),
        'ubicacion' => $validador->texto('ubicacion', 'La ubicación', 255),
        'sitio_web' => $validador->url('sitio_web', 'El sitio web', 255),
        'telefono_contacto' => $validador->patron('telefono_contacto', 'El teléfono', '/^[0-9 +()-]{8,15}$/', 'de 8 a 15 dígitos', 15),
    ];
    $validador->aceptado('acepta_terminos', 'Debes aceptar los términos de uso y el aviso de privacidad.');
    $valores = array_diff_key($datos, ['contrasena' => true]);

    if ($validador->valido()) {
        $errores = (new RegistroServicio())->registrarEmpresa($datos, Peticion::archivo('logotipo'));

        if ($errores === []) {
            Sesion::avisar('Registramos tu empresa. La administración revisará tus datos antes de que puedas publicar vacantes.');
            Ruta::redirigir('empresa/vacantes.php');
        }
    } else {
        $errores = $validador->errores();
    }
}

Vista::pagina('publico/registro-empresa', [
    'errores' => $errores,
    'valores' => $valores,
    'modales' => true,
]);
