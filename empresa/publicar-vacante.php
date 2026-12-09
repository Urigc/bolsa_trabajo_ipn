<?php

declare(strict_types=1);

use NexoTalento\Datos\Conexion;
use NexoTalento\Nucleo\Peticion;
use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Presentacion\Etiquetas;
use NexoTalento\Repositorios\CatalogoRepositorio;
use NexoTalento\Repositorios\VacanteRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use NexoTalento\Validacion\Validador;

require dirname(__DIR__) . '/app/arranque.php';

$cuenta = Acceso::exigir(Acceso::EMPRESA);
$vacantes = new VacanteRepositorio();
$catalogo = new CatalogoRepositorio();
$vacanteId = Peticion::entero('id') ?: null;
$vacante = $vacanteId === null ? null : $vacantes->deEmpresaPorId($vacanteId, $cuenta['perfil_id']);

if ($vacanteId !== null && ($vacante === null || $vacante['estado_vacante'] === 'CERRADA')) {
    Sesion::avisar('La vacante no existe o ya está cerrada, por lo que no se puede editar.', 'error');
    Ruta::redirigir('empresa/vacantes.php');
}

$areas = $catalogo->areas();
$errores = [];
$valores = $vacante ?? ['semestre_minimo' => 1, 'habilidades' => [], 'tecnologias' => []];

if (Peticion::esPost() && $cuenta['validada_admin']) {
    Peticion::exigirToken();

    $validador = new Validador(Peticion::datos());
    $datos = [
        'titulo_puesto' => $validador->texto('titulo_puesto', 'El título del puesto', 160, true, 5),
        'descripcion' => $validador->texto('descripcion', 'La descripción', 5000, true, 30),
        'area_id' => $validador->entero('area_id', 'El área del conocimiento', 1, PHP_INT_MAX),
        'semestre_minimo' => $validador->entero('semestre_minimo', 'El semestre mínimo', 1, 15),
        'modalidad' => $validador->opcion('modalidad', 'La modalidad', array_keys(Etiquetas::MODALIDADES)),
        'tipo_jornada' => $validador->opcion('tipo_jornada', 'El tipo de jornada', array_keys(Etiquetas::JORNADAS)),
        'sueldo_neto' => $validador->decimal('sueldo_neto', 'El sueldo neto', 1, 99999999),
        'ubicacion' => $validador->texto('ubicacion', 'La ubicación', 255),
    ];
    $habilidades = $validador->enteros('habilidades');
    $tecnologias = $validador->enteros('tecnologias');

    if ($datos['area_id'] !== null && !in_array($datos['area_id'], array_column($areas, 'id'), true)) {
        $validador->agregarError('Selecciona un área del conocimiento válida.');
    }

    if ($habilidades === [] && $tecnologias === []) {
        $validador->agregarError('Marca al menos un requisito para que el sistema pueda calcular la afinidad.');
    }

    if ($validador->valido()) {
        try {
            $vacantes->guardar($cuenta['perfil_id'], $datos, $habilidades, $tecnologias, $vacanteId);
            Sesion::avisar($vacanteId === null ? 'Publicamos tu vacante. Ya aparece en el feed de los estudiantes.' : 'Guardamos los cambios de la vacante.');
            Ruta::redirigir('empresa/vacantes.php');
        } catch (PDOException $error) {
            if (!Conexion::esReglaNegocio($error)) {
                throw $error;
            }

            $validador->agregarError(Conexion::mensajeError($error));
        }
    }

    $errores = $validador->errores();
    $valores = $datos + ['habilidades' => $habilidades, 'tecnologias' => $tecnologias];
}

Vista::pagina('empresa/publicar-vacante', [
    'cuenta' => $cuenta,
    'modales' => true,
    'vacanteId' => $vacanteId,
    'areas' => $areas,
    'habilidades' => $catalogo->habilidadesPorArea(),
    'tecnologias' => $catalogo->tecnologiasPorCategoria(),
    'errores' => $errores,
    'valores' => $valores,
]);
