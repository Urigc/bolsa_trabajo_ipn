<?php

use NexoTalento\Presentacion\Etiquetas;

?>
    <header>
      <a href="<?= url('index.php') ?>"><img src="<?= url('assets/img/logo.svg') ?>" alt="" width="36" height="36">NexoTalento</a>
      <nav aria-label="Principal">
        <ul>
<?php foreach (Etiquetas::NAVEGACION[$cuenta['rol']] as $clave => [$ruta, $texto]): ?>
          <li><a href="<?= url($ruta) ?>"<?= $clave === $actual ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
      <details>
        <summary><?php parcial('avatar', ['foto' => $cuenta['foto_url'], 'texto' => $cuenta['titulo']]); ?><span><?= e($cuenta['titulo']) ?><small><?= e($cuenta['detalle']) ?></small></span></summary>
        <form action="<?= url('cerrar-sesion.php') ?>" method="post">
          <p><?= e($cuenta['correo']) ?></p>
          <?= campo_token() ?>
          <button type="submit" class="boton-texto">Cerrar sesión</button>
        </form>
      </details>
    </header>
