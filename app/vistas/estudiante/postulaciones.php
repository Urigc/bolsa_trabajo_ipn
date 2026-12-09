<?php

use NexoTalento\Presentacion\Etiquetas;

parcial('inicio', [
    'titulo' => 'Mis postulaciones',
    'entidad' => 'estudiante',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'postulaciones',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Mis postulaciones</h1>
      <p>Consulta en qué etapa va cada proceso. Las empresas actualizan el estatus conforme avanzan con su selección.</p>
    </section>

    <section id="postulaciones" aria-label="Postulaciones">
      <nav class="pestanas" aria-label="Filtrar por etapa">
        <ul>
          <li><a href="<?= url('estudiante/postulaciones.php') ?>"<?= $grupo === '' ? ' aria-current="page"' : '' ?>>Todas <small><?= (int) $conteos['todas'] ?></small></a></li>
          <li><a href="<?= url('estudiante/postulaciones.php', ['estatus' => 'en_proceso']) ?>"<?= $grupo === 'en_proceso' ? ' aria-current="page"' : '' ?>>En proceso <small><?= (int) $conteos['en_proceso'] ?></small></a></li>
          <li><a href="<?= url('estudiante/postulaciones.php', ['estatus' => 'finalizadas']) ?>"<?= $grupo === 'finalizadas' ? ' aria-current="page"' : '' ?>>Finalizadas <small><?= (int) $conteos['finalizadas'] ?></small></a></li>
        </ul>
      </nav>
<?php if ($postulaciones === []): ?>
      <p class="vacio">Aún no tienes postulaciones en esta sección. Explora el feed para encontrar vacantes afines a tu perfil.</p>
<?php endif; ?>
<?php foreach ($postulaciones as $postulacion): ?>

      <article aria-labelledby="postulacion-<?= (int) $postulacion['postulacion_id'] ?>">
        <ul class="etiquetas">
          <li data-tipo="area"><?= e($postulacion['nombre_area']) ?></li>
          <li><?= e(Etiquetas::MODALIDADES[$postulacion['modalidad']]) ?></li>
        </ul>
        <p class="estado" data-estado="<?= e(Etiquetas::ESTADOS_CSS[$postulacion['estatus']]) ?>"><?= e(Etiquetas::ESTATUS_POSTULACION[$postulacion['estatus']]) ?></p>
        <h2 id="postulacion-<?= (int) $postulacion['postulacion_id'] ?>"><?= e($postulacion['titulo_puesto']) ?></h2>
        <p><?= e($postulacion['nombre_comercial']) ?></p>
        <dl>
          <div><dt>Postulada</dt><dd><?= fecha_larga($postulacion['fecha_postulacion']) ?></dd></div>
          <div><dt>Sueldo neto mensual</dt><dd><?= moneda($postulacion['sueldo_neto']) ?></dd></div>
          <div><dt>Afinidad</dt><dd><?= porcentaje($postulacion['score_match']) ?></dd></div>
          <div><dt>Vacante</dt><dd><?= e(Etiquetas::ESTADOS_VACANTE[$postulacion['estado_vacante']]) ?></dd></div>
        </dl>
<?php if (isset(Etiquetas::ETAPAS[$postulacion['estatus']])): ?>
        <ol aria-label="Etapas del proceso">
<?php foreach (Etiquetas::ETAPAS as $clave => $etapa): ?>
          <li<?= $clave === $postulacion['estatus'] ? ' aria-current="step"' : '' ?>><?= e($etapa) ?></li>
<?php endforeach; ?>
        </ol>
<?php endif; ?>
        <p><?= e(Etiquetas::MENSAJES_ESTATUS[$postulacion['estatus']]) ?></p>
<?php if ($postulacion['retirable']): ?>
        <p><button type="button" class="boton-secundario" data-abrir="retirar" data-id="<?= (int) $postulacion['postulacion_id'] ?>" data-detalle="<?= e($postulacion['titulo_puesto']) ?>">Retirar postulación</button></p>
<?php else: ?>
        <p><a class="boton" href="<?= url('estudiante/feed.php') ?>">Buscar vacantes similares</a></p>
<?php endif; ?>
      </article>
<?php endforeach; ?>
    </section>

    <dialog id="retirar" aria-labelledby="titulo-retirar">
      <h2 id="titulo-retirar">¿Retirar tu postulación?</h2>
      <p>Vas a retirar tu postulación a <strong data-campo="vacante">esta vacante</strong>. La empresa dejará de ver tu perfil en su lista de candidatos y no podrás volver a postularte.</p>
      <form action="<?= url('estudiante/postulaciones.php', ['estatus' => $grupo]) ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="retirar">
        <input type="hidden" name="postulacion_id" value="" data-id>
        <p><button class="boton boton-secundario" formmethod="dialog" value="cancelar">Conservar postulación</button><button type="submit" class="boton-peligro">Retirar postulación</button></p>
      </form>
    </dialog>
<?php parcial('fin'); ?>
