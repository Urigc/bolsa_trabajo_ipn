<?php parcial('inicio', [
    'titulo' => 'Unidades académicas',
    'entidad' => 'administrador',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'unidades',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Unidades académicas</h1>
      <p>Registra las escuelas que participan en la bolsa de trabajo y administra sus carreras.</p>
      <p><button type="button" data-abrir="nueva-unidad">Registrar unidad</button></p>
    </section>

    <section id="resumen" aria-label="Resumen de la bolsa de trabajo">
      <dl class="metricas">
        <div><dt>Unidades activas</dt><dd><?= (int) $resumen['total_unidades_activas'] ?></dd><dd><?= (int) $resumen['total_carreras'] ?> carreras registradas</dd></div>
        <div><dt>Estudiantes</dt><dd><?= (int) $resumen['total_estudiantes'] ?></dd><dd><?= (int) $resumen['total_postulaciones'] ?> postulaciones enviadas</dd></div>
        <div><dt>Empresas</dt><dd><?= (int) $resumen['total_empresas'] ?></dd><dd><?= (int) $resumen['total_empresas_validadas'] ?> validadas</dd></div>
        <div><dt>Vacantes abiertas</dt><dd><?= (int) $resumen['total_vacantes_abiertas'] ?></dd><dd>Visibles en el feed</dd></div>
      </dl>
    </section>

    <section id="herramientas" aria-label="Búsqueda">
      <form action="<?= url('admin/unidades.php') ?>" method="get" role="search">
        <label>Buscar unidad
          <input type="search" name="q" value="<?= e($busqueda) ?>" maxlength="100" placeholder="Nombre o siglas">
        </label>
        <label>Estado
          <select name="activo">
            <option value="">Todas</option>
            <option value="1"<?= elegido('1', $activo) ?>>Activas</option>
            <option value="0"<?= elegido('0', $activo) ?>>Inactivas</option>
          </select>
        </label>
        <button type="submit" class="boton-secundario">Buscar</button>
      </form>
    </section>

    <section id="tabla" aria-label="Unidades registradas">
<?php if ($unidades === []): ?>
      <p class="vacio">No hay unidades que coincidan con la búsqueda.</p>
<?php else: ?>
      <figure class="panel">
        <table>
          <caption><?= count($unidades) ?> <?= count($unidades) === 1 ? 'unidad académica' : 'unidades académicas' ?></caption>
          <thead>
            <tr>
              <th scope="col">Siglas</th>
              <th scope="col">Unidad académica</th>
              <th scope="col">Fundación</th>
              <th scope="col">Carreras</th>
              <th scope="col">Estado</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($unidades as $unidad): ?>
            <tr>
              <td><strong><?= e($unidad['siglas']) ?></strong></td>
              <td><strong><?= e($unidad['nombre']) ?></strong><small><?= e($unidad['ubicacion'] ?? 'Sin ubicación') ?></small></td>
              <td><?= e($unidad['anio_fundacion'] ?? 'Sin dato') ?></td>
              <td><?= (int) $unidad['carreras_activas'] ?> de <?= (int) $unidad['total_carreras'] ?></td>
              <td><span class="estado" data-estado="<?= $unidad['activo'] ? 'activa' : 'inactiva' ?>"><?= $unidad['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
              <td>
                <form action="<?= url('admin/unidades.php', ['q' => $busqueda, 'activo' => $activo]) ?>" method="post">
                  <?= campo_token() ?>
                  <input type="hidden" name="accion" value="cambiar-activo">
                  <input type="hidden" name="unidad_id" value="<?= (int) $unidad['id'] ?>">
                  <button type="submit" class="boton-texto" name="activo" value="<?= $unidad['activo'] ? '0' : '1' ?>"><?= $unidad['activo'] ? 'Desactivar' : 'Activar' ?></button>
                  <a class="boton boton-secundario" href="<?= url('admin/unidades.php', ['editar' => $unidad['id']]) ?>">Editar</a>
                  <a class="boton boton-secundario" href="<?= url('admin/carreras.php', ['unidad' => $unidad['id']]) ?>">Carreras</a>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </figure>
<?php endif; ?>
    </section>

    <dialog id="nueva-unidad" aria-labelledby="titulo-nueva"<?= $dialogo === 'nueva' ? ' data-abierto' : '' ?>>
      <h2 id="titulo-nueva">Registrar unidad académica</h2>
      <p>La unidad aparece en el registro de estudiantes en cuanto tiene carreras activas.</p>
<?php parcial('formulario-unidad', ['valores' => $dialogo === 'nueva' ? $valores : [], 'errores' => $dialogo === 'nueva' ? $errores : []]); ?>
    </dialog>
<?php if ($dialogo === 'editar'): ?>

    <dialog id="editar-unidad" aria-labelledby="titulo-editar" data-abierto>
      <h2 id="titulo-editar">Editar unidad académica</h2>
      <p>Los cambios se reflejan de inmediato en el registro y en el directorio de planes de estudio.</p>
<?php parcial('formulario-unidad', ['valores' => $valores, 'errores' => $errores]); ?>
    </dialog>
<?php endif; ?>
<?php parcial('fin'); ?>
