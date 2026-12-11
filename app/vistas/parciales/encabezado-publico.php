<?php

use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;

$sesion = Sesion::cuenta();
?>
    <header>
      <a href="<?= url('index.php') ?>"><img src="<?= url('assets/img/logo.svg') ?>" alt="" width="36" height="36">NexoTalento</a>
      <nav aria-label="Principal">
        <ul>
          <li><a href="<?= url('index.php') ?>"<?= $actual === 'inicio' ? ' aria-current="page"' : '' ?>>Inicio</a></li>
          <li><a href="<?= url('index.php') ?>#demostracion">Video</a></li>
<?php if ($actual === 'inicio'): ?>
          <li><a href="#como-funciona">Cómo funciona</a></li>
<?php endif; ?>
          <li><a href="<?= url('index.php') ?>#empresas">Para empresas</a></li>
          <li><a href="<?= url('index.php') ?>#unidades">Unidades académicas</a></li>
        </ul>
      </nav>
<?php if ($sesion !== null): ?>
      <p><a class="boton" href="<?= url(Acceso::inicio($sesion['rol'])) ?>">Ir a mi panel</a></p>
<?php elseif ($actual === 'login'): ?>
      <p><a class="boton boton-secundario" href="<?= url('registro.php') ?>">Crear cuenta</a></p>
<?php elseif ($actual === 'registro'): ?>
      <p><a href="<?= url('login.php') ?>">Iniciar sesión</a></p>
<?php else: ?>
      <p><a href="<?= url('login.php') ?>">Iniciar sesión</a><a class="boton" href="<?= url('registro.php') ?>">Crear cuenta</a></p>
<?php endif; ?>
    </header>
