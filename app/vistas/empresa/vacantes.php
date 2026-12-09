<?php

use NexoTalento\Presentacion\Etiquetas;

parcial('inicio', [
    'titulo' => 'Panel de reclutamiento',
    'entidad' => 'empresa',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'vacantes',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Panel de reclutamiento</h1>
      <p><?= $cuenta['validada_admin'] ? 'Gestiona tus vacantes y revisa a los estudiantes que se postularon a cada una.' : 'La administración está validando los datos de tu empresa. Podrás publicar vacantes en cuanto se apruebe tu registro.' ?></p>
<?php if ($cuenta['validada_admin']): ?>
      <p><a class="boton" href="<?= url('empresa/publicar-vacante.php') ?>">Publicar vacante</a></p>
<?php endif; ?>
    </section>

    <section id="resumen" aria-label="Resumen">
      <dl class="metricas">
        <div><dt>Vacantes activas</dt><dd><?= (int) $resumen['vacantes_activas'] ?></dd><dd><?= (int) $resumen['vacantes_pausadas'] ?> en pausa</dd></div>
        <div><dt>Postulaciones recibidas</dt><dd><?= (int) $resumen['postulaciones'] ?></dd><dd><?= (int) $resumen['postulaciones_semana'] ?> en los últimos 7 días</dd></div>
        <div><dt>Candidatos en entrevista</dt><dd><?= (int) $resumen['en_entrevista'] ?></dd><dd><?= plural($resumen['sin_revisar'], 'postulación sin revisar', 'postulaciones sin revisar') ?></dd></div>
      </dl>
    </section>

    <section id="mis-vacantes" aria-label="Vacantes publicadas">
      <nav class="pestanas" aria-label="Filtrar por estado">
        <ul>
          <li><a href="<?= url('empresa/vacantes.php') ?>"<?= $estado === '' ? ' aria-current="page"' : '' ?>>Todas <small><?= $conteos[''] ?></small></a></li>
<?php foreach (Etiquetas::ESTADOS_VACANTE as $clave => $texto): ?>
          <li><a href="<?= url('empresa/vacantes.php', ['estado' => $clave]) ?>"<?= $estado === $clave ? ' aria-current="page"' : '' ?>><?= e($texto) ?>s <small><?= $conteos[$clave] ?></small></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php if ($vacantes === []): ?>
      <p class="vacio">No tienes vacantes en esta sección.</p>
<?php endif; ?>
<?php foreach ($vacantes as $vacante): ?>

      <article aria-labelledby="vacante-<?= (int) $vacante['id'] ?>">
        <ul class="etiquetas">
          <li data-tipo="area"><?= e($vacante['nombre_area']) ?></li>
          <li><?= e(Etiquetas::JORNADAS[$vacante['tipo_jornada']]) ?></li>
        </ul>
        <p class="estado" data-estado="<?= e(Etiquetas::ESTADOS_CSS[$vacante['estado_vacante']]) ?>"><?= e(Etiquetas::ESTADOS_VACANTE[$vacante['estado_vacante']]) ?></p>
        <h2 id="vacante-<?= (int) $vacante['id'] ?>"><?= e($vacante['titulo_puesto']) ?></h2>
        <p><?= e(Etiquetas::MODALIDADES[$vacante['modalidad']]) ?> en <?= e($vacante['ubicacion']) ?></p>
        <dl>
          <div><dt>Sueldo neto mensual</dt><dd><?= moneda($vacante['sueldo_neto']) ?></dd></div>
          <div><dt>Publicada</dt><dd><?= e(hace($vacante['fecha_publicacion'])) ?></dd></div>
          <div><dt>Postulaciones</dt><dd><?= (int) $vacante['total_postulaciones'] ?></dd></div>
          <div><dt>Afinidad promedio</dt><dd><?= $vacante['afinidad_promedio'] === null ? 'Sin datos' : porcentaje($vacante['afinidad_promedio']) ?></dd></div>
        </dl>
<?php if ($vacante['estado_vacante'] === 'CERRADA'): ?>
        <p><strong><?= plural($vacante['seleccionados'], 'seleccionado', 'seleccionados') ?>.</strong> El historial de postulaciones se conserva para consulta.</p>
        <p><a class="boton boton-secundario" href="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id']]) ?>">Ver historial</a></p>
<?php else: ?>
        <p><?= $vacante['estado_vacante'] === 'PAUSADA' ? 'En pausa: no aparece en el feed de los estudiantes. ' : '' ?><strong><?= (int) $vacante['sin_revisar'] ?> sin revisar</strong> de <?= plural($vacante['total_postulaciones'], 'postulación', 'postulaciones') ?>.</p>
        <form action="<?= url('empresa/vacantes.php', ['estado' => $estado]) ?>" method="post">
          <?= campo_token() ?>
          <input type="hidden" name="accion" value="cambiar-estado">
          <input type="hidden" name="vacante_id" value="<?= (int) $vacante['id'] ?>">
          <button type="button" class="boton-texto" data-abrir="cerrar-vacante" data-id="<?= (int) $vacante['id'] ?>" data-detalle="<?= e($vacante['titulo_puesto']) ?>">Cerrar vacante</button>
          <button type="submit" class="boton-secundario" name="estado" value="<?= $vacante['estado_vacante'] === 'ABIERTA' ? 'PAUSADA' : 'ABIERTA' ?>"><?= $vacante['estado_vacante'] === 'ABIERTA' ? 'Pausar' : 'Reactivar' ?></button>
          <a class="boton boton-secundario" href="<?= url('empresa/publicar-vacante.php', ['id' => $vacante['id']]) ?>">Editar</a>
          <a class="boton" href="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id']]) ?>">Ver candidatos</a>
        </form>
<?php endif; ?>
      </article>
<?php endforeach; ?>
    </section>

    <dialog id="cerrar-vacante" aria-labelledby="titulo-cerrar">
      <h2 id="titulo-cerrar">¿Cerrar la vacante?</h2>
      <p>La vacante <strong data-campo="vacante">seleccionada</strong> dejará de aparecer en el feed y no podrá reabrirse. El historial de postulaciones se conserva.</p>
      <form action="<?= url('empresa/vacantes.php', ['estado' => $estado]) ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="cambiar-estado">
        <input type="hidden" name="estado" value="CERRADA">
        <input type="hidden" name="vacante_id" value="" data-id>
        <p><button class="boton boton-secundario" formmethod="dialog" value="cancelar">Mantener abierta</button><button type="submit" class="boton-peligro">Cerrar vacante</button></p>
      </form>
    </dialog>
<?php parcial('fin'); ?>
