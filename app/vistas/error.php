<?php parcial('inicio', [
    'titulo' => $titulo,
    'entidad' => 'publico',
    'cuenta' => null,
    'modales' => false,
    'aviso' => null,
    'actual' => '',
]); ?>
    <section id="cierre" aria-labelledby="titulo-error">
      <h1 id="titulo-error"><?= e($titulo) ?></h1>
      <p><?= e($mensaje) ?></p>
      <p><a class="boton" href="<?= url('index.php') ?>">Volver al inicio</a></p>
    </section>
<?php parcial('fin'); ?>
