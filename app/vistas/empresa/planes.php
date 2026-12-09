<?php parcial('inicio', [
    'titulo' => 'Planes de estudio',
    'entidad' => 'empresa',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'planes',
]); ?>
    <section id="encabezado" aria-labelledby="titulo-pagina">
      <h1 id="titulo-pagina">Planes de estudio</h1>
      <p>Consulta las carreras de cada unidad académica y su perfil de egreso para definir los requisitos de tus vacantes.</p>
    </section>

    <section id="directorio" aria-label="Directorio de unidades académicas">
<?php if ($unidad === null): ?>
      <p class="vacio">Aún no hay unidades académicas registradas.</p>
<?php else: ?>
      <nav aria-label="Unidades académicas">
        <ul>
<?php foreach ($unidades as $opcion): ?>
          <li><a href="<?= url('empresa/planes.php', ['unidad' => $opcion['id']]) ?>"<?= (int) $opcion['id'] === (int) $unidad['id'] ? ' aria-current="true"' : '' ?>><abbr title="<?= e($opcion['nombre']) ?>"><?= e($opcion['siglas']) ?></abbr><?= e($opcion['nombre']) ?><small><?= (int) $opcion['total_carreras'] ?> <?= (int) $opcion['total_carreras'] === 1 ? 'carrera' : 'carreras' ?></small></a></li>
<?php endforeach; ?>
        </ul>
      </nav>

      <section aria-labelledby="titulo-unidad">
        <h2 id="titulo-unidad"><?= e($unidad['nombre']) ?></h2>
        <p><?= e($unidad['ubicacion'] ?? 'Ubicación por confirmar') ?><?= $unidad['anio_fundacion'] === null ? '' : '. Fundada en ' . (int) $unidad['anio_fundacion'] ?>.</p>
<?php if ($carreras === []): ?>
        <p class="vacio">Esta unidad aún no tiene carreras activas.</p>
<?php endif; ?>
<?php foreach ($carreras as $carrera): ?>

        <article aria-labelledby="carrera-<?= (int) $carrera['id'] ?>">
          <ul class="etiquetas">
            <li data-tipo="area"><?= e($carrera['nombre_area']) ?></li>
            <li><?= (int) $carrera['estudiantes'] ?> <?= (int) $carrera['estudiantes'] === 1 ? 'estudiante registrado' : 'estudiantes registrados' ?></li>
          </ul>
          <h3 id="carrera-<?= (int) $carrera['id'] ?>"><?= e($carrera['nombre']) ?></h3>
          <p>Perfil de ingreso: <?= e($carrera['perfil_ingreso']) ?></p>
          <details>
            <summary>Perfil de egreso</summary>
            <p><?= e($carrera['perfil_egreso']) ?></p>
          </details>
<?php if ($carrera['plan_estudios_url'] !== null): ?>
          <p><a href="<?= e($carrera['plan_estudios_url']) ?>">Consultar el plan de estudios</a></p>
<?php endif; ?>
        </article>
<?php endforeach; ?>
      </section>
<?php endif; ?>
    </section>
<?php parcial('fin'); ?>
