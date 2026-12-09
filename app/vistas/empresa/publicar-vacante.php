<?php

use NexoTalento\Presentacion\Etiquetas;

$editando = $vacanteId !== null;

parcial('inicio', [
    'titulo' => $editando ? 'Editar vacante' : 'Publicar vacante',
    'entidad' => 'empresa',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => $editando ? 'vacantes' : 'publicar',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <nav aria-label="Ruta">
        <ol>
          <li><a href="<?= url('empresa/vacantes.php') ?>">Mis vacantes</a></li>
          <li aria-current="page"><?= $editando ? 'Editar vacante' : 'Publicar vacante' ?></li>
        </ol>
      </nav>
      <h1 id="titulo-pagina"><?= $editando ? 'Editar vacante' : 'Publicar vacante' ?></h1>
      <p>La vacante aparece en el feed de los estudiantes en cuanto la publicas. Los requisitos que marques se usan para calcular la afinidad: las habilidades pesan 60 % y las tecnologías 40 %.</p>
    </section>

    <section id="formulario" aria-label="Datos de la vacante">
<?php if (!$cuenta['validada_admin']): ?>
      <p class="vacio">Tu empresa aún no está validada por la administración. En cuanto se apruebe tu registro podrás publicar vacantes desde aquí.</p>
<?php else: ?>
      <form id="nueva-vacante" class="panel" action="<?= url('empresa/publicar-vacante.php', ['id' => $vacanteId]) ?>" method="post">
<?php parcial('errores', ['errores' => $errores]); ?>
        <?= campo_token() ?>
        <fieldset>
          <legend>Información del puesto</legend>
          <label class="campo-completo">Título del puesto
            <input type="text" name="titulo_puesto" value="<?= valor($valores, 'titulo_puesto') ?>" minlength="5" maxlength="160" placeholder="Desarrollador web Jr." required>
            <small>Usa el nombre con el que los estudiantes buscarían el puesto. Máximo 160 caracteres.</small>
          </label>
          <label class="campo-completo">Descripción
            <textarea name="descripcion" minlength="30" maxlength="5000" required placeholder="Objetivo del puesto, responsabilidades, equipo de trabajo y lo que aprenderá la persona seleccionada."><?= valor($valores, 'descripcion') ?></textarea>
          </label>
          <label>Área del conocimiento
            <select name="area_id" required>
              <option value="">Selecciona un área</option>
<?php foreach ($areas as $area): ?>
              <option value="<?= (int) $area['id'] ?>"<?= elegido($area['id'], $valores['area_id'] ?? '') ?>><?= e($area['nombre']) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>Semestre mínimo
            <input type="number" name="semestre_minimo" value="<?= valor($valores, 'semestre_minimo') ?>" min="1" max="15" required>
            <small>Los estudiantes de semestres anteriores no podrán postularse.</small>
          </label>
        </fieldset>

        <fieldset>
          <legend>Condiciones</legend>
          <label>Modalidad
            <select name="modalidad" required>
              <option value="">Selecciona una modalidad</option>
<?php foreach (Etiquetas::MODALIDADES as $clave => $texto): ?>
              <option value="<?= e($clave) ?>"<?= elegido($clave, $valores['modalidad'] ?? '') ?>><?= e($texto) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>Tipo de jornada
            <select name="tipo_jornada" required>
              <option value="">Selecciona un tipo</option>
<?php foreach (Etiquetas::JORNADAS as $clave => $texto): ?>
              <option value="<?= e($clave) ?>"<?= elegido($clave, $valores['tipo_jornada'] ?? '') ?>><?= e($texto) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>Sueldo neto mensual en MXN
            <input type="number" name="sueldo_neto" value="<?= valor($valores, 'sueldo_neto') ?>" min="1" step="0.01" placeholder="18000" required>
          </label>
          <label>Ubicación
            <input type="text" name="ubicacion" value="<?= valor($valores, 'ubicacion') ?>" maxlength="255" placeholder="Polanco, Ciudad de México" required>
          </label>
        </fieldset>

        <fieldset>
          <legend>Requisitos</legend>
          <p class="campo-completo">Marca las habilidades y tecnologías indispensables. Con ellas se calcula la afinidad de cada estudiante.</p>
<?php foreach ($habilidades as $area => $opciones): ?>
          <fieldset>
            <legend>Habilidades: <?= e($area) ?></legend>
<?php foreach ($opciones as $opcion): ?>
            <label><input type="checkbox" name="habilidades[]" value="<?= (int) $opcion['id'] ?>"<?= marcado(in_array($opcion['id'], $valores['habilidades'], true)) ?>><?= e($opcion['nombre']) ?></label>
<?php endforeach; ?>
          </fieldset>
<?php endforeach; ?>
<?php foreach ($tecnologias as $categoria => $opciones): ?>
          <fieldset>
            <legend>Tecnologías: <?= e($categoria) ?></legend>
<?php foreach ($opciones as $opcion): ?>
            <label><input type="checkbox" name="tecnologias[]" value="<?= (int) $opcion['id'] ?>"<?= marcado(in_array($opcion['id'], $valores['tecnologias'], true)) ?>><?= e($opcion['nombre']) ?></label>
<?php endforeach; ?>
          </fieldset>
<?php endforeach; ?>
        </fieldset>

        <p><a class="boton boton-secundario" href="<?= url('empresa/vacantes.php') ?>">Cancelar</a><button type="button" data-abrir="confirmar"><?= $editando ? 'Guardar cambios' : 'Publicar vacante' ?></button></p>
      </form>
<?php endif; ?>

      <aside class="panel" aria-labelledby="titulo-consejos">
        <h2 id="titulo-consejos">Antes de publicar</h2>
        <ul>
          <li><strong>Pocos requisitos, bien elegidos</strong>Entre 4 y 6 requisitos dan una afinidad más útil que una lista larga.</li>
          <li><strong>Sueldo visible</strong>Las vacantes con sueldo claro reciben más postulaciones.</li>
          <li><strong>Revisa los planes de estudio</strong>Consulta el perfil de egreso de cada carrera en <a href="<?= url('empresa/planes.php') ?>">Planes de estudio</a>.</li>
        </ul>
      </aside>
    </section>
<?php if ($cuenta['validada_admin']): ?>

    <dialog id="confirmar" aria-labelledby="titulo-confirmar">
      <h2 id="titulo-confirmar"><?= $editando ? '¿Guardar los cambios?' : '¿Publicar la vacante?' ?></h2>
      <p><?= $editando ? 'La afinidad de los postulantes se recalcula con los requisitos nuevos.' : 'Se mostrará de inmediato en el feed de los estudiantes. Después podrás editarla, pausarla o cerrarla desde tu panel.' ?></p>
      <form method="dialog">
        <p><button class="boton boton-secundario" value="cancelar">Seguir editando</button><button type="submit" form="nueva-vacante"><?= $editando ? 'Guardar ahora' : 'Publicar ahora' ?></button></p>
      </form>
    </dialog>
<?php endif; ?>
<?php parcial('fin'); ?>
