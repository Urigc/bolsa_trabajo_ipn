<?php

use NexoTalento\Presentacion\Etiquetas;

parcial('inicio', [
    'titulo' => 'Vacantes para ti',
    'entidad' => 'estudiante',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'feed',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Vacantes para ti</h1>
      <p>Ordenadas por afinidad con tu perfil de <?= e($cuenta['nombre_carrera']) ?>. Ajusta los filtros para acotar la búsqueda.</p>
    </section>

    <section id="buscador" aria-label="Búsqueda de vacantes">
      <aside id="filtros" class="panel" aria-label="Filtros">
        <form id="busqueda" action="<?= url('estudiante/feed.php') ?>" method="get" role="search">
          <label>Palabra clave
            <input type="search" name="q" value="<?= e($filtros['q']) ?>" maxlength="100" placeholder="Puesto, descripción o empresa">
          </label>
          <label>Área del conocimiento
            <select name="area_id">
              <option value="">Todas las áreas</option>
<?php foreach ($areas as $area): ?>
              <option value="<?= (int) $area['id'] ?>"<?= elegido($area['id'], $filtros['area_id']) ?>><?= e($area['nombre']) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <fieldset>
            <legend>Modalidad</legend>
<?php foreach (Etiquetas::MODALIDADES as $clave => $texto): ?>
            <label><input type="checkbox" name="modalidad[]" value="<?= e($clave) ?>"<?= marcado(in_array($clave, $filtros['modalidad'], true)) ?>><?= e($texto) ?></label>
<?php endforeach; ?>
          </fieldset>
          <fieldset>
            <legend>Tipo de jornada</legend>
<?php foreach (Etiquetas::JORNADAS as $clave => $texto): ?>
            <label><input type="checkbox" name="jornada[]" value="<?= e($clave) ?>"<?= marcado(in_array($clave, $filtros['jornada'], true)) ?>><?= e($texto) ?></label>
<?php endforeach; ?>
          </fieldset>
          <fieldset>
            <legend>Sueldo neto mensual</legend>
            <label>Mínimo
              <input type="number" name="sueldo_min" value="<?= $filtros['sueldo_min'] ?: '' ?>" min="0" step="500">
            </label>
            <label>Máximo
              <input type="number" name="sueldo_max" value="<?= $filtros['sueldo_max'] ?: '' ?>" min="0" step="500">
            </label>
          </fieldset>
          <p>
            <label><input type="checkbox" name="solo_elegibles" value="1"<?= marcado($filtros['solo_elegibles']) ?>>Sólo vacantes para mi semestre</label>
            <label><input type="checkbox" name="solo_mi_area" value="1"<?= marcado($filtros['solo_mi_area']) ?>>Sólo vacantes de mi área</label>
            <label><input type="checkbox" name="ocultar_postuladas" value="1"<?= marcado($filtros['ocultar_postuladas']) ?>>Ocultar las que ya postulé</label>
          </p>
          <button type="submit">Aplicar filtros</button>
        </form>
      </aside>

      <section id="vacantes" aria-label="Resultados">
        <p><?= $total ?> <?= $total === 1 ? 'vacante encontrada' : 'vacantes encontradas' ?>
          <label>Ordenar por
            <select name="orden" form="busqueda">
              <option value="afinidad"<?= elegido('afinidad', $filtros['orden']) ?>>Mayor afinidad</option>
              <option value="recientes"<?= elegido('recientes', $filtros['orden']) ?>>Más recientes</option>
              <option value="sueldo"<?= elegido('sueldo', $filtros['orden']) ?>>Mejor sueldo</option>
            </select>
          </label>
        </p>
<?php if ($vacantes === []): ?>
        <p class="vacio">No hay vacantes abiertas con estos filtros. Prueba con menos filtros o vuelve más tarde.</p>
<?php endif; ?>
<?php foreach ($vacantes as $vacante): ?>

        <article aria-labelledby="vacante-<?= (int) $vacante['vacante_id'] ?>">
          <ul class="etiquetas">
            <li data-tipo="area"><?= e($vacante['nombre_area']) ?></li>
            <li><?= e(Etiquetas::JORNADAS[$vacante['tipo_jornada']]) ?></li>
          </ul>
          <h2 id="vacante-<?= (int) $vacante['vacante_id'] ?>"><?= e($vacante['titulo_puesto']) ?></h2>
          <p><?= e($vacante['nombre_comercial']) ?><?= $vacante['validada_admin'] ? ', empresa verificada' : '' ?></p>
          <dl>
            <div><dt>Sueldo neto mensual</dt><dd><?= moneda($vacante['sueldo_neto']) ?></dd></div>
            <div><dt>Modalidad</dt><dd><?= e(Etiquetas::MODALIDADES[$vacante['modalidad']]) ?></dd></div>
            <div><dt>Ubicación</dt><dd><?= e($vacante['ubicacion']) ?></dd></div>
            <div><dt>Semestre mínimo</dt><dd><?= (int) $vacante['semestre_minimo'] ?>.º</dd></div>
          </dl>
          <p><strong><?= porcentaje($vacante['score_match']) ?></strong><?= $vacante['requisitos_totales'] > 0 ? 'de afinidad: cumples ' . $vacante['requisitos_cumplidos'] . ' de ' . $vacante['requisitos_totales'] . ' requisitos' : 'de afinidad: la vacante no define requisitos' ?><meter min="0" max="100" value="<?= e($vacante['score_match']) ?>"><?= porcentaje($vacante['score_match']) ?></meter></p>
<?php if (isset($requisitos[$vacante['vacante_id']])): ?>
          <ul class="etiquetas">
<?php foreach ($requisitos[$vacante['vacante_id']] as $requisito): ?>
            <li data-tipo="<?= $requisito['cumple'] ? 'cumple' : 'falta' ?>"><?= e($requisito['nombre']) ?></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
          <details>
            <summary>Ver descripción de la vacante</summary>
            <p><?= e($vacante['descripcion']) ?></p>
          </details>
<?php if ($vacante['ya_postulado']): ?>
          <p><span class="estado" data-estado="enviada">Ya te postulaste</span><a class="boton boton-secundario" href="<?= url('estudiante/postulaciones.php') ?>">Ver seguimiento</a></p>
<?php elseif (!$vacante['cumple_semestre']): ?>
          <p><span class="estado" data-estado="pausada">Disponible desde el <?= (int) $vacante['semestre_minimo'] ?>.º semestre</span></p>
<?php else: ?>
          <p><button type="button" data-abrir="postular" data-id="<?= (int) $vacante['vacante_id'] ?>" data-detalle="<?= e($vacante['titulo_puesto'] . ' en ' . $vacante['nombre_comercial']) ?>">Postularme</button></p>
<?php endif; ?>
        </article>
<?php endforeach; ?>
<?php parcial('paginacion', ['pagina' => $pagina, 'paginas' => $paginas, 'ruta' => 'estudiante/feed.php', 'parametros' => $parametros]); ?>
      </section>
    </section>

    <dialog id="postular" aria-labelledby="titulo-postular">
      <h2 id="titulo-postular">Confirma tu postulación</h2>
      <p>Vas a postularte a <strong data-campo="vacante">esta vacante</strong>. La empresa verá tu perfil, tus certificaciones y la nota que escribas.</p>
      <form action="<?= url('estudiante/feed.php', $parametros + ['pagina' => $pagina > 1 ? $pagina : null]) ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="postular">
        <input type="hidden" name="vacante_id" value="" data-id>
        <label>Nota de presentación
          <textarea name="nota_estudiante" maxlength="2000" placeholder="Cuéntale a la empresa por qué te interesa la vacante."></textarea>
          <small>Opcional. Máximo 2000 caracteres.</small>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit">Enviar postulación</button></p>
      </form>
    </dialog>
<?php parcial('fin'); ?>
