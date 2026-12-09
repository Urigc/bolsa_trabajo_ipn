<?php parcial('inicio', [
    'titulo' => 'Catálogo de habilidades',
    'entidad' => 'administrador',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'habilidades',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Catálogo de habilidades</h1>
      <p>Competencias que los estudiantes declaran en su perfil y que las empresas usan como requisitos. Cada área debe tener al menos <?= (int) $minimo ?> habilidades activas.</p>
      <p><button type="button" data-abrir="nueva-habilidad">Agregar habilidad</button></p>
    </section>

    <section id="cobertura" aria-label="Cobertura por área">
      <dl class="metricas">
<?php foreach ($cobertura as $area): ?>
        <div><dt><?= e($area['nombre']) ?></dt><dd><?= (int) $area['activas'] ?></dd><dd><?= (int) $area['activas'] >= $minimo ? 'Habilidades activas, cumple el mínimo de ' . (int) $minimo : 'Faltan ' . ($minimo - (int) $area['activas']) . ' para el mínimo de ' . (int) $minimo ?></dd><dd><meter min="0" max="<?= (int) $minimo ?>" low="<?= (int) $minimo - 1 ?>" optimum="<?= (int) $minimo ?>" value="<?= min((int) $area['activas'], (int) $minimo) ?>"><?= (int) $area['activas'] ?> de <?= (int) $minimo ?></meter></dd></div>
<?php endforeach; ?>
      </dl>
    </section>

    <section id="tabla" aria-label="Habilidades del catálogo">
      <nav class="pestanas" aria-label="Filtrar por área">
        <ul>
          <li><a href="<?= url('admin/habilidades.php') ?>"<?= $areaId === 0 ? ' aria-current="page"' : '' ?>>Todas <small><?= (int) $totalCatalogo ?></small></a></li>
<?php foreach ($cobertura as $area): ?>
          <li><a href="<?= url('admin/habilidades.php', ['area' => $area['id']]) ?>"<?= $areaId === (int) $area['id'] ? ' aria-current="page"' : '' ?>><?= e($area['nombre']) ?> <small><?= (int) $area['total'] ?></small></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php if ($habilidades === []): ?>
      <p class="vacio">No hay habilidades en esta área.</p>
<?php else: ?>
      <figure class="panel">
        <table>
          <caption><?= $total ?> <?= $total === 1 ? 'habilidad' : 'habilidades' ?> en el catálogo</caption>
          <thead>
            <tr>
              <th scope="col">Habilidad</th>
              <th scope="col">Área</th>
              <th scope="col">Estudiantes que la declaran</th>
              <th scope="col">Vacantes que la piden</th>
              <th scope="col">Estado</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($habilidades as $habilidad): ?>
            <tr>
              <td><strong><?= e($habilidad['nombre']) ?></strong><?php if ($habilidad['descripcion'] !== null): ?><small><?= e($habilidad['descripcion']) ?></small><?php endif; ?></td>
              <td><?= e($habilidad['nombre_area']) ?></td>
              <td><?= (int) $habilidad['estudiantes'] ?></td>
              <td><?= (int) $habilidad['vacantes'] ?></td>
              <td><span class="estado" data-estado="<?= $habilidad['activo'] ? 'activa' : 'inactiva' ?>"><?= $habilidad['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
              <td>
<?php if ($habilidad['activo']): ?>
                <button type="button" class="boton-texto" data-abrir="desactivar" data-id="<?= (int) $habilidad['id'] ?>" data-detalle="<?= e($habilidad['nombre']) ?>">Desactivar</button>
<?php else: ?>
                <form action="<?= url('admin/habilidades.php', ['area' => $areaId ?: null, 'pagina' => $pagina > 1 ? $pagina : null]) ?>" method="post">
                  <?= campo_token() ?>
                  <input type="hidden" name="accion" value="cambiar-activo">
                  <input type="hidden" name="habilidad_id" value="<?= (int) $habilidad['id'] ?>">
                  <button type="submit" class="boton-texto" name="activo" value="1">Activar</button>
                </form>
<?php endif; ?>
                <a class="boton boton-secundario" href="<?= url('admin/habilidades.php', ['area' => $areaId ?: null, 'pagina' => $pagina > 1 ? $pagina : null, 'editar' => $habilidad['id']]) ?>">Editar</a>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </figure>
<?php endif; ?>
<?php parcial('paginacion', ['pagina' => $pagina, 'paginas' => $paginas, 'ruta' => 'admin/habilidades.php', 'parametros' => ['area' => $areaId ?: null]]); ?>
    </section>

    <dialog id="nueva-habilidad" aria-labelledby="titulo-nueva"<?= $dialogo === 'nueva' ? ' data-abierto' : '' ?>>
      <h2 id="titulo-nueva">Agregar habilidad</h2>
      <p>La habilidad estará disponible de inmediato en el perfil de los estudiantes y en el formulario de vacantes.</p>
<?php parcial('formulario-habilidad', ['areas' => $areas, 'areaId' => $areaId, 'pagina' => $pagina, 'valores' => $dialogo === 'nueva' ? $valores : ['area_id' => $areaId ?: ''], 'errores' => $dialogo === 'nueva' ? $errores : []]); ?>
    </dialog>
<?php if ($dialogo === 'editar'): ?>

    <dialog id="editar-habilidad" aria-labelledby="titulo-editar" data-abierto>
      <h2 id="titulo-editar">Editar habilidad</h2>
      <p>El cambio de nombre se refleja en todos los perfiles y vacantes que la usan.</p>
<?php parcial('formulario-habilidad', ['areas' => $areas, 'areaId' => $areaId, 'pagina' => $pagina, 'valores' => $valores, 'errores' => $errores]); ?>
    </dialog>
<?php endif; ?>

    <dialog id="desactivar" aria-labelledby="titulo-desactivar">
      <h2 id="titulo-desactivar">¿Desactivar la habilidad?</h2>
      <p><strong data-campo="habilidad">La habilidad</strong> dejará de ofrecerse en los formularios. Los perfiles y las vacantes que ya la usan la conservan.</p>
      <form action="<?= url('admin/habilidades.php', ['area' => $areaId ?: null, 'pagina' => $pagina > 1 ? $pagina : null]) ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="cambiar-activo">
        <input type="hidden" name="activo" value="0">
        <input type="hidden" name="habilidad_id" value="" data-id>
        <p><button class="boton boton-secundario" formmethod="dialog" value="cancelar">Cancelar</button><button type="submit" class="boton-peligro">Desactivar</button></p>
      </form>
    </dialog>
<?php parcial('fin'); ?>
