<?php parcial('inicio', [
    'titulo' => 'Carreras de ' . $unidad['siglas'],
    'entidad' => 'administrador',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'carreras',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <nav aria-label="Ruta">
        <ol>
          <li><a href="<?= url('admin/unidades.php') ?>">Unidades académicas</a></li>
          <li aria-current="page"><?= e($unidad['siglas']) ?></li>
        </ol>
      </nav>
      <h1 id="titulo-pagina">Carreras de la <?= e($unidad['siglas']) ?></h1>
      <p><?= e($unidad['nombre']) ?><?= $unidad['ubicacion'] === null ? '' : ', ' . e($unidad['ubicacion']) ?>. Los estudiantes eligen estas carreras al registrarse.</p>
      <p><button type="button" data-abrir="nueva-carrera">Agregar carrera</button></p>
    </section>

    <section id="resumen" aria-label="Resumen de la unidad">
      <dl class="metricas">
        <div><dt>Carreras activas</dt><dd><?= (int) $resumen['carreras_activas'] ?></dd><dd>De <?= (int) $resumen['carreras_total'] ?> registradas</dd></div>
        <div><dt>Estudiantes registrados</dt><dd><?= (int) $resumen['estudiantes'] ?></dd><dd>En todas las carreras de la unidad</dd></div>
        <div><dt>Vacantes afines abiertas</dt><dd><?= (int) $resumen['vacantes_afines'] ?></dd><dd>En las áreas de sus carreras activas</dd></div>
      </dl>
    </section>

    <section id="herramientas" aria-label="Cambiar de unidad">
      <form action="<?= url('admin/carreras.php') ?>" method="get">
        <label>Unidad académica
          <select name="unidad">
<?php foreach ($unidades as $opcion): ?>
            <option value="<?= (int) $opcion['id'] ?>"<?= elegido($opcion['id'], $unidad['id']) ?>><?= e($opcion['siglas'] . ', ' . $opcion['nombre']) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="boton-secundario">Ver carreras</button>
      </form>
    </section>

    <section id="tabla" aria-label="Carreras registradas">
<?php if ($carreras === []): ?>
      <p class="vacio">Esta unidad aún no tiene carreras. Agrega la primera para que aparezca en el registro de estudiantes.</p>
<?php else: ?>
      <figure class="panel">
        <table>
          <caption><?= count($carreras) ?> <?= count($carreras) === 1 ? 'carrera registrada' : 'carreras registradas' ?> en la <?= e($unidad['siglas']) ?></caption>
          <thead>
            <tr>
              <th scope="col">Carrera</th>
              <th scope="col">Área</th>
              <th scope="col">Plan de estudios</th>
              <th scope="col">Estudiantes</th>
              <th scope="col">Estado</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($carreras as $carrera): ?>
            <tr>
              <td><strong><?= e($carrera['nombre']) ?></strong></td>
              <td><?= e($carrera['nombre_area']) ?></td>
              <td><?php if ($carrera['plan_estudios_url'] === null): ?>Sin enlace<?php else: ?><a href="<?= e($carrera['plan_estudios_url']) ?>">Consultar plan</a><?php endif; ?></td>
              <td><?= (int) $carrera['estudiantes'] ?></td>
              <td><span class="estado" data-estado="<?= $carrera['activo'] ? 'activa' : 'inactiva' ?>"><?= $carrera['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
              <td>
                <form action="<?= url('admin/carreras.php', ['unidad' => $unidad['id']]) ?>" method="post">
                  <?= campo_token() ?>
                  <input type="hidden" name="accion" value="cambiar-activo">
                  <input type="hidden" name="carrera_id" value="<?= (int) $carrera['id'] ?>">
                  <button type="submit" class="boton-texto" name="activo" value="<?= $carrera['activo'] ? '0' : '1' ?>"><?= $carrera['activo'] ? 'Desactivar' : 'Activar' ?></button>
                  <a class="boton boton-secundario" href="<?= url('admin/carreras.php', ['unidad' => $unidad['id'], 'editar' => $carrera['id']]) ?>">Editar</a>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </figure>
<?php endif; ?>
    </section>

    <dialog id="nueva-carrera" aria-labelledby="titulo-nueva"<?= $dialogo === 'nueva' ? ' data-abierto' : '' ?>>
      <h2 id="titulo-nueva">Agregar carrera a la <?= e($unidad['siglas']) ?></h2>
      <p>Los perfiles de ingreso y egreso se muestran a las empresas en el directorio de planes de estudio.</p>
<?php parcial('formulario-carrera', ['unidad' => $unidad, 'areas' => $areas, 'valores' => $dialogo === 'nueva' ? $valores : [], 'errores' => $dialogo === 'nueva' ? $errores : []]); ?>
    </dialog>
<?php if ($dialogo === 'editar'): ?>

    <dialog id="editar-carrera" aria-labelledby="titulo-editar" data-abierto>
      <h2 id="titulo-editar">Editar carrera</h2>
      <p>Los cambios se reflejan en el registro de estudiantes y en el directorio de planes de estudio.</p>
<?php parcial('formulario-carrera', ['unidad' => $unidad, 'areas' => $areas, 'valores' => $valores, 'errores' => $errores]); ?>
    </dialog>
<?php endif; ?>
<?php parcial('fin'); ?>
