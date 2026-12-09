<?php

$esEmpresa = $tipo === 'empresa';

parcial('inicio', [
    'titulo' => $esEmpresa ? 'Acceso para empresas' : 'Iniciar sesión',
    'descripcion' => 'Accede a NexoTalento para consultar vacantes afines o gestionar tus procesos de reclutamiento.',
    'entidad' => 'publico',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'login',
]); ?>
    <section id="acceso" aria-labelledby="titulo-acceso">
      <h1 id="titulo-acceso"><?= $esEmpresa ? 'Acceso para empresas' : 'Inicia sesión' ?></h1>
      <p><?= $esEmpresa ? 'Entra con el correo corporativo que registraste para tu empresa.' : 'Usa el correo y la contraseña con los que te registraste.' ?></p>
      <nav class="pestanas" aria-label="Tipo de cuenta">
        <ul>
          <li><a href="<?= url('login.php') ?>"<?= $esEmpresa ? '' : ' aria-current="page"' ?>>Estudiante o egresado</a></li>
          <li><a href="<?= url('login.php', ['tipo' => 'empresa']) ?>"<?= $esEmpresa ? ' aria-current="page"' : '' ?>>Empresa</a></li>
        </ul>
      </nav>
      <form action="<?= url('login.php', ['tipo' => $esEmpresa ? 'empresa' : null]) ?>" method="post">
<?php parcial('errores', ['errores' => $errores]); ?>
        <?= campo_token() ?>
        <label><?= $esEmpresa ? 'Correo corporativo' : 'Correo electrónico' ?>
          <input type="email" name="correo" value="<?= valor($valores, 'correo') ?>" placeholder="<?= $esEmpresa ? 'reclutamiento@empresa.com' : 'nombre@alumno.ipn.mx' ?>" maxlength="150" autocomplete="email" required>
        </label>
        <label>Contraseña
          <input type="password" name="password" maxlength="72" autocomplete="current-password" required>
        </label>
        <p><small>¿Olvidaste tu contraseña? Solicita el restablecimiento a la administración de la bolsa de trabajo.</small></p>
        <button type="submit"><?= $esEmpresa ? 'Entrar al panel de empresa' : 'Entrar' ?></button>
      </form>
<?php if ($esEmpresa): ?>
      <p>¿Tu empresa aún no está registrada? <a href="<?= url('registro-empresa.php') ?>">Registra tu empresa</a></p>
      <aside aria-label="Beneficios para empresas">
        <hgroup>
          <h2>Talento con la formación que tu equipo necesita</h2>
          <p>Gestiona tus vacantes, revisa postulantes y encuentra candidatos sugeridos según los requisitos que definiste.</p>
        </hgroup>
        <ul>
          <li><strong>Candidatos con afinidad calculada</strong>Ve de inmediato qué requisitos cumple cada postulante.</li>
          <li><strong>Directorio de planes de estudio</strong>Consulta el perfil de egreso de cada carrera antes de publicar.</li>
          <li><strong>Proceso trazable</strong>Avanza a cada candidato de la revisión a la entrevista y la selección.</li>
        </ul>
      </aside>
<?php else: ?>
      <p>¿Aún no tienes cuenta? <a href="<?= url('registro.php') ?>">Crea tu cuenta de estudiante</a></p>
      <aside aria-label="Beneficios para estudiantes">
        <hgroup>
          <h2>Tu próxima vacante ya te está esperando</h2>
          <p>Entra para ver las oportunidades ordenadas según tu afinidad y continuar con tus postulaciones.</p>
        </hgroup>
        <ul>
          <li><strong>Vacantes afines primero</strong>El feed compara tus habilidades con los requisitos de cada empresa.</li>
          <li><strong>Seguimiento en tiempo real</strong>Consulta si tu postulación está en revisión, en entrevista o seleccionada.</li>
          <li><strong>Empresas verificadas</strong>Todas las empresas pasan por la validación de la institución.</li>
        </ul>
      </aside>
<?php endif; ?>
    </section>
<?php parcial('fin'); ?>
