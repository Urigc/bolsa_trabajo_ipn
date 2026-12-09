<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\CatalogoRepositorio;
use NexoTalento\Repositorios\EstudianteRepositorio;
use NexoTalento\Repositorios\UsuarioRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Servicios\ArchivoInvalido;
use NexoTalento\Servicios\ArchivoServicio;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::ESTUDIANTE);
$estudianteId = $cuenta['perfil_id'];
$estudiantes = new EstudianteRepositorio();
$archivos = new ArchivoServicio();
$errores = [];
$dialogo = '';
$valores = [];

if (Peticion::esPost()) {
    Peticion::exigirToken();

    $accion = Peticion::accion();
    $validador = new Validador(Peticion::datos());

    $mensaje = match ($accion) {
        'editar-datos' => (static function () use ($validador, $estudiantes, $archivos, $estudianteId, $cuenta): string {
            $datos = [
                'telefono' => $validador->patron('telefono', 'El teléfono', '/^[0-9 +()-]{8,20}$/', 'de 8 a 20 dígitos', 20, false),
                'no_boleta' => $validador->patron('no_boleta', 'La boleta', '/^[0-9]{10}$/', 'de 10 dígitos', 10, false),
                'semestre_actual' => $validador->entero('semestre_actual', 'El semestre actual', 1, 15),
                'resumen_profesional' => $validador->texto('resumen_profesional', 'El resumen profesional', 3000, false),
            ];

            if ($datos['no_boleta'] !== null && $estudiantes->existeBoleta($datos['no_boleta'], $estudianteId)) {
                $validador->agregarError('Ese número de boleta ya pertenece a otra cuenta.');
            }

            $foto = Peticion::archivo('foto');

            if (!$validador->valido()) {
                return '';
            }

            if ($foto !== null) {
                try {
                    $archivos->eliminar((new UsuarioRepositorio())->actualizarFoto($cuenta['usuario_id'], $archivos->guardarImagen($foto, 'fotos')));
                } catch (ArchivoInvalido $error) {
                    $validador->agregarError($error->getMessage());

                    return '';
                }
            }

            $estudiantes->actualizarDatos($estudianteId, $datos);

            return 'Guardamos tus datos.';
        })(),
        'guardar-habilidad' => (static function () use ($validador, $estudiantes, $estudianteId): string {
            $habilidadId = $validador->entero('habilidad_id', 'La habilidad', 1, PHP_INT_MAX);
            $nivel = $validador->entero('nivel_dominio', 'El nivel de dominio', 1, 5);

            if ($validador->valido() && $estudiantes->guardarHabilidad($estudianteId, $habilidadId, $nivel) === 0) {
                $validador->agregarError('La habilidad seleccionada no está disponible o ya tenía ese nivel.');
            }

            return 'Actualizamos tus habilidades.';
        })(),
        'quitar-habilidad' => (static function () use ($validador, $estudiantes, $estudianteId): string {
            $habilidadId = $validador->entero('habilidad_id', 'La habilidad', 1, PHP_INT_MAX);

            if ($validador->valido()) {
                $estudiantes->quitarHabilidad($estudianteId, $habilidadId);
            }

            return 'Quitamos la habilidad de tu perfil.';
        })(),
        'editar-tecnologias' => (static function () use ($validador, $estudiantes, $estudianteId): string {
            $estudiantes->reemplazarTecnologias($estudianteId, $validador->enteros('tecnologias'));

            return 'Actualizamos tus tecnologías.';
        })(),
        'agregar-certificacion' => (static function () use ($validador, $estudiantes, $archivos, $estudianteId): string {
            $datos = [
                'titulo' => $validador->texto('titulo', 'El título', 180),
                'institucion_emisora' => $validador->texto('institucion_emisora', 'La institución emisora', 150),
                'fecha_emision' => $validador->fecha('fecha_emision', 'La fecha de emisión', '1990-01-01', date('Y-m-d'), false),
            ];
            $documento = Peticion::archivo('archivo');

            if ($documento === null) {
                $validador->agregarError('Adjunta el documento probatorio.');
            }

            if (!$validador->valido()) {
                return '';
            }

            try {
                $datos['archivo_url'] = $archivos->guardarDocumento($documento, 'certificaciones');
            } catch (ArchivoInvalido $error) {
                $validador->agregarError($error->getMessage());

                return '';
            }

            $estudiantes->agregarCertificacion($estudianteId, $datos);

            return 'Agregamos tu certificación.';
        })(),
        'quitar-certificacion' => (static function () use ($validador, $estudiantes, $archivos, $estudianteId): string {
            $certificacionId = $validador->entero('certificacion_id', 'La certificación', 1, PHP_INT_MAX);

            if ($validador->valido()) {
                $archivos->eliminar($estudiantes->quitarCertificacion($estudianteId, $certificacionId));
            }

            return 'Quitamos la certificación de tu perfil.';
        })(),
        default => '',
    };

    if ($mensaje !== '' && $validador->valido()) {
        Sesion::avisar($mensaje);
        Ruta::volver();
    }

    $errores = $validador->errores() ?: ['La acción solicitada no existe.'];
    $dialogo = $accion;
    $valores = Peticion::datos();
}

$catalogo = new CatalogoRepositorio();
$perfil = $estudiantes->perfil($estudianteId);
$tecnologias = $estudiantes->tecnologias($estudianteId);

Vista::pagina('estudiante/perfil', [
    'cuenta' => $cuenta,
    'modales' => true,
    'perfil' => $perfil,
    'formulario' => $dialogo === '' ? $perfil : $valores + $perfil,
    'habilidades' => $estudiantes->habilidades($estudianteId),
    'tecnologias' => $tecnologias,
    'tecnologiasPropias' => array_column($tecnologias, 'id'),
    'certificaciones' => $estudiantes->certificaciones($estudianteId),
    'catalogoHabilidades' => $catalogo->habilidadesPorArea(),
    'catalogoTecnologias' => $catalogo->tecnologiasPorCategoria(),
    'errores' => $errores,
    'dialogo' => $dialogo,
    'valores' => $valores,
]);
