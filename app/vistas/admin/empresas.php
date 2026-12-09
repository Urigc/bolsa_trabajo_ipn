<?php parcial('inicio', [
    'titulo' => 'Empresas registradas',
    'entidad' => 'administrador',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'empresas',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Empresas registradas</h1>
      <p>Valida el RFC y los datos de contacto de cada empresa antes de permitirle publicar. Puedes suspender una cuenta para ocultar sus vacantes del feed.</p>
    </section>

    <section id="herramientas" aria-label="Búsqueda">
      <form action="<?= url('admin/empresas.php') ?>" method="get" role="search">
        <label>Buscar empresa
          <input type="search" name="q" value="<?= e($busqueda) ?>" maxlength="100" placeholder="Nombre comercial, razón social o RFC">
        </label>
        <input type="hidden" name="estado" value="<?= e($estado) ?>">
        <button type="submit" class="boton-secundario">Buscar</button>
      </form>
    </section>

    <section id="tabla" aria-label="Empresas">
      <nav class="pestanas" aria-label="Filtrar por estado">
        <ul>
          <li><a href="<?= url('admin/empresas.php', ['q' => $busqueda]) ?>"<?= $estado === '' ? ' aria-current="page"' : '' ?>>Todas <small><?= (int) $conteos['todas'] ?></small></a></li>
          <li><a href="<?= url('admin/empresas.php', ['q' => $busqueda, 'estado' => 'pendientes']) ?>"<?= $estado === 'pendientes' ? ' aria-current="page"' : '' ?>>Por validar <small><?= (int) $conteos['pendientes'] ?></small></a></li>
          <li><a href="<?= url('admin/empresas.php', ['q' => $busqueda, 'estado' => 'validadas']) ?>"<?= $estado === 'validadas' ? ' aria-current="page"' : '' ?>>Validadas <small><?= (int) $conteos['validadas'] ?></small></a></li>
          <li><a href="<?= url('admin/empresas.php', ['q' => $busqueda, 'estado' => 'suspendidas']) ?>"<?= $estado === 'suspendidas' ? ' aria-current="page"' : '' ?>>Suspendidas <small><?= (int) $conteos['suspendidas'] ?></small></a></li>
        </ul>
      </nav>
<?php if ($empresas === []): ?>
      <p class="vacio">No hay empresas en esta sección.</p>
<?php else: ?>
      <figure class="panel">
        <table>
          <caption><?= count($empresas) ?> <?= count($empresas) === 1 ? 'empresa' : 'empresas' ?></caption>
          <thead>
            <tr>
              <th scope="col">Empresa</th>
              <th scope="col">RFC</th>
              <th scope="col">Contacto</th>
              <th scope="col">Vacantes abiertas</th>
              <th scope="col">Estado</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($empresas as $empresa): ?>
            <tr>
              <td><strong><?= e($empresa['nombre_comercial']) ?></strong><small><?= e($empresa['razon_social']) ?>, <?= e($empresa['sector_giro']) ?></small></td>
              <td><?= e($empresa['rfc']) ?></td>
              <td><strong><?= e($empresa['correo']) ?></strong><small><?= e($empresa['telefono_contacto']) ?></small></td>
              <td><?= (int) $empresa['vacantes_abiertas'] ?></td>
              <td><span class="estado" data-estado="<?= !$empresa['activo'] ? 'rechazada' : ($empresa['validada_admin'] ? 'activa' : 'pausada') ?>"><?= !$empresa['activo'] ? 'Suspendida' : ($empresa['validada_admin'] ? 'Validada' : 'Por validar') ?></span></td>
              <td>
                <form action="<?= url('admin/empresas.php', ['q' => $busqueda, 'estado' => $estado]) ?>" method="post">
                  <?= campo_token() ?>
                  <input type="hidden" name="accion" value="activar">
                  <input type="hidden" name="empresa_id" value="<?= (int) $empresa['id'] ?>">
                  <button type="submit" class="boton-texto" name="valor" value="<?= $empresa['activo'] ? '0' : '1' ?>"><?= $empresa['activo'] ? 'Suspender' : 'Reactivar' ?></button>
                </form>
                <form action="<?= url('admin/empresas.php', ['q' => $busqueda, 'estado' => $estado]) ?>" method="post">
                  <?= campo_token() ?>
                  <input type="hidden" name="accion" value="validar">
                  <input type="hidden" name="empresa_id" value="<?= (int) $empresa['id'] ?>">
<?php if ($empresa['validada_admin']): ?>
                  <button type="submit" class="boton-secundario" name="valor" value="0">Retirar validación</button>
<?php else: ?>
                  <button type="submit" name="valor" value="1">Validar</button>
<?php endif; ?>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </figure>
<?php endif; ?>
    </section>
<?php parcial('fin'); ?>
