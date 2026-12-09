<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Presentacion\Etiquetas;
use NexoTalento\Repositorios\AcademicoRepositorio;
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

    $validador = new Validador(Peticion::datos());
    $datos = [
        'correo' => $validador->correo('correo', 'El correo electrónico'),
        'contrasena' => $validador->contrasena('password', 'password_confirmacion'),
        'nombre' => $validador->texto('nombre', 'El nombre', 100),
        'apellidos' => $validador->texto('apellidos', 'Los apellidos', 120),
        'fecha_nacimiento' => $validador->fecha('fecha_nacimiento', 'La fecha de nacimiento', date('Y-m-d', strtotime('-80 years')), date('Y-m-d', strtotime('-15 years'))),
        'sexo' => $validador->opcion('sexo', 'El sexo', array_keys(Etiquetas::SEXOS)) ?? 'NO_ESPECIFICA',
        'telefono' => $validador->patron('telefono', 'El teléfono', '/^[0-9 +()-]{8,20}$/', 'de 8 a 20 dígitos', 20, false),
        'carrera_id' => $validador->entero('carrera_id', 'La carrera', 1, PHP_INT_MAX),
        'no_boleta' => $validador->patron('no_boleta', 'La boleta', '/^[0-9]{10}$/', 'de 10 dígitos', 10, false),
        'semestre_actual' => $validador->entero('semestre_actual', 'El semestre actual', 1, 15),
    ];
    $validador->aceptado('acepta_terminos', 'Debes aceptar los términos de uso y el aviso de privacidad.');
    $valores = array_diff_key($datos, ['contrasena' => true]);

    if ($validador->valido()) {
        $errores = (new RegistroServicio())->registrarEstudiante($datos, Peticion::archivo('foto'));

        if ($errores === []) {
            Sesion::avisar('Tu cuenta está lista. Completa tus habilidades y tecnologías para calcular tu afinidad.');
            Ruta::redirigir('estudiante/perfil.php');
        }
    } else {
        $errores = $validador->errores();
    }
}

Vista::pagina('publico/registro', [
    'carreras' => (new AcademicoRepositorio())->carrerasPorUnidad(),
    'errores' => $errores,
    'valores' => $valores,
    'modales' => true,
]);
