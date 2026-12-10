<?php

use NexoTalento\Presentacion\Etiquetas;

$sugeridos = $vista === 'sugeridos';

parcial('inicio', [
    'titulo' => 'Candidatos de ' . $vacante['titulo_puesto'],
    'entidad' => 'empresa',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'vacantes',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <nav aria-label="Ruta">
        <ol>
          <li><a href="<?= url('empresa/vacantes.php') ?>">Mis vacantes</a></li>
          <li aria-current="page">Candidatos</li>
        </ol>
      </nav>
      <h1 id="titulo-pagina"><?= e($vacante['titulo_puesto']) ?></h1>
      <p><?= $sugeridos ? 'Estudiantes que aún no se postulan y tienen al menos ' . porcentaje($umbral) . ' de afinidad con los requisitos.' : 'Candidatos postulados, ordenados por afinidad con los requisitos de la vacante.' ?></p>
<?php if ($vacante['estado_vacante'] !== 'CERRADA'): ?>
      <p><a class="boton boton-secundario" href="<?= url('empresa/publicar-vacante.php', ['id' => $vacante['id']]) ?>">Editar vacante</a></p>
<?php endif; ?>
      <dl class="metricas">
        <div><dt>Postulaciones</dt><dd><?= (int) $resumen['total'] ?></dd><dd><?= plural($resumen['sin_revisar'], 'nueva sin revisar', 'nuevas sin revisar') ?></dd></div>
        <div><dt>En entrevista</dt><dd><?= (int) $resumen['en_entrevista'] ?></dd><dd><?= plural($resumen['conteos']['SELECCIONADO'], 'seleccionado', 'seleccionados') ?></dd></div>
        <div><dt>Afinidad promedio</dt><dd><?= $resumen['afinidad_promedio'] === null ? 'Sin datos' : porcentaje($resumen['afinidad_promedio']) ?></dd><dd>60 % habilidades y 40 % tecnologías</dd></div>
      </dl>
    </section>

    <section id="candidatos" aria-label="<?= $sugeridos ? 'Candidatos sugeridos' : 'Candidatos postulados' ?>">
      <nav class="pestanas" aria-label="Filtrar por estatus">
        <ul>
          <li><a href="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id']]) ?>"<?= $vista === '' ? ' aria-current="page"' : '' ?>>Todos <small><?= $resumen['conteos'][''] ?></small></a></li>
          <li><a href="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id'], 'estatus' => 'ENVIADA']) ?>"<?= $vista === 'ENVIADA' ? ' aria-current="page"' : '' ?>>Nuevos <small><?= $resumen['conteos']['ENVIADA'] ?></small></a></li>
<?php foreach (Etiquetas::ESTATUS_EDITABLES as $clave => $texto): ?>
          <li><a href="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id'], 'estatus' => $clave]) ?>"<?= $vista === $clave ? ' aria-current="page"' : '' ?>><?= e($texto) ?> <small><?= $resumen['conteos'][$clave] ?></small></a></li>
<?php endforeach; ?>
<?php if ($vacante['estado_vacante'] === 'ABIERTA'): ?>
          <li><a href="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id'], 'estatus' => 'sugeridos']) ?>"<?= $sugeridos ? ' aria-current="page"' : '' ?>>Sugeridos</a></li>
<?php endif; ?>
        </ul>
      </nav>
<?php if ($candidatos === []): ?>
      <p class="vacio"><?= $sugeridos ? 'Por ahora ningún estudiante sin postular alcanza la afinidad mínima. Revisa los requisitos de la vacante.' : 'No hay candidatos en esta sección.' ?></p>
<?php endif; ?>
<?php foreach ($candidatos as $candidato): ?>

      <article aria-labelledby="candidato-<?= (int) $candidato['estudiante_id'] ?>">
<?php parcial('avatar', ['foto' => $candidato['foto_url'], 'partes' => [$candidato['nombre'], $candidato['apellidos']]]); ?>
        <hgroup>
          <h2 id="candidato-<?= (int) $candidato['estudiante_id'] ?>"><?= e($candidato['nombre'] . ' ' . $candidato['apellidos']) ?></h2>
          <p><?= e($candidato['nombre_carrera']) ?>, <?= e($candidato['siglas_unidad']) ?>, <?= semestre($candidato['semestre_actual']) ?></p>
        </hgroup>
        <ul class="etiquetas">
<?php foreach ($requisitos[$candidato['estudiante_id']] ?? [] as $requisito): ?>
          <li data-tipo="<?= $requisito['cumple'] ? 'cumple' : 'falta' ?>"><?= e($requisito['nombre']) ?></li>
<?php endforeach; ?>
        </ul>
        <p><strong><?= porcentaje($candidato['score_match']) ?></strong>de afinidad<meter min="0" max="100" value="<?= e($candidato['score_match']) ?>"><?= porcentaje($candidato['score_match']) ?></meter><?php if (!$sugeridos): ?><span class="estado" data-estado="<?= e(Etiquetas::ESTADOS_CSS[$candidato['estatus']]) ?>"><?= e(Etiquetas::ESTATUS_POSTULACION[$candidato['estatus']]) ?></span><?php endif; ?></p>
        <details>
          <summary>Ver resumen del candidato</summary>
          <dl>
            <div><dt>Correo</dt><dd><?= e($candidato['correo']) ?></dd></div>
            <div><dt>Teléfono</dt><dd><?= e($candidato['telefono'] ?? 'Sin registrar') ?></dd></div>
            <div><dt>Requisitos cumplidos</dt><dd><?= (int) $candidato['requisitos_cumplidos'] ?> de <?= (int) $candidato['requisitos_totales'] ?></dd></div>
<?php if ($sugeridos): ?>
            <div><dt>Semestre</dt><dd><?= $candidato['cumple_semestre'] ? 'Cumple el mínimo' : 'Debajo del mínimo' ?></dd></div>
<?php else: ?>
            <div><dt>Postulado</dt><dd><?= fecha_larga($candidato['fecha_postulacion']) ?></dd></div>
<?php endif; ?>
          </dl>
<?php if (!$sugeridos && $candidato['nota_estudiante'] !== null): ?>
          <p>Nota del estudiante: <?= e($candidato['nota_estudiante']) ?></p>
<?php endif; ?>
          <p><?= e($candidato['resumen_profesional'] ?? 'El estudiante aún no escribe su resumen profesional.') ?></p>
<?php if (isset($certificaciones[$candidato['estudiante_id']])): ?>
          <ul>
<?php foreach ($certificaciones[$candidato['estudiante_id']] as $certificacion): ?>
            <li><a href="<?= url('certificacion.php', ['id' => $certificacion['id']]) ?>"><?= e($certificacion['titulo']) ?></a>, <?= e($certificacion['institucion_emisora']) ?></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </details>
        <p><a class="boton boton-secundario" href="mailto:<?= e($candidato['correo']) ?>"><?= $sugeridos ? 'Invitar por correo' : 'Escribir correo' ?></a><?php if (!$sugeridos && $candidato['estatus'] !== 'SELECCIONADO'): ?><button type="button" data-abrir="estatus" data-id="<?= (int) $candidato['postulacion_id'] ?>" data-detalle="<?= e($candidato['nombre'] . ' ' . $candidato['apellidos']) ?>">Cambiar estatus</button><?php endif; ?></p>
      </article>
<?php endforeach; ?>
    </section>

    <dialog id="estatus" aria-labelledby="titulo-estatus">
      <h2 id="titulo-estatus">Cambiar estatus</h2>
      <p>Candidato: <strong data-campo="candidato">seleccionado</strong>. El estudiante verá el nuevo estatus en su lista de postulaciones. Una postulación seleccionada ya no puede cambiar.</p>
      <form action="<?= url('empresa/candidatos.php', ['vacante' => $vacante['id'], 'estatus' => $vista]) ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="cambiar-estatus">
        <input type="hidden" name="postulacion_id" value="" data-id>
        <label>Nuevo estatus
          <select name="estatus" required>
            <option value="">Selecciona un estatus</option>
<?php foreach (Etiquetas::ESTATUS_EDITABLES as $clave => $texto): ?>
            <option value="<?= e($clave) ?>"><?= e($texto) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit">Guardar estatus</button></p>
      </form>
    </dialog>
<?php parcial('fin'); ?>
