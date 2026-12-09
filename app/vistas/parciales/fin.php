  </main>

<?php if ($pieCompleto ?? false): ?>
  <footer>
    <p><strong>NexoTalento</strong>Bolsa de trabajo de la Escuela Superior de Cómputo del Instituto Politécnico Nacional.</p>
    <nav aria-label="Estudiantes">
      <h2>Estudiantes</h2>
      <ul>
        <li><a href="<?= url('registro.php') ?>">Crear cuenta</a></li>
        <li><a href="<?= url('login.php') ?>">Iniciar sesión</a></li>
        <li><a href="<?= url('estudiante/feed.php') ?>">Buscar vacantes</a></li>
      </ul>
    </nav>
    <nav aria-label="Empresas">
      <h2>Empresas</h2>
      <ul>
        <li><a href="<?= url('registro-empresa.php') ?>">Registrar empresa</a></li>
        <li><a href="<?= url('login.php', ['tipo' => 'empresa']) ?>">Acceso para empresas</a></li>
        <li><a href="<?= url('empresa/planes.php') ?>">Planes de estudio</a></li>
      </ul>
    </nav>
    <p>© <?= date('Y') ?> NexoTalento. Instituto Politécnico Nacional, Escuela Superior de Cómputo.</p>
  </footer>
<?php else: ?>
  <footer>
    <p>© <?= date('Y') ?> NexoTalento. Instituto Politécnico Nacional, Escuela Superior de Cómputo.</p>
  </footer>
<?php endif; ?>
</body>
</html>
