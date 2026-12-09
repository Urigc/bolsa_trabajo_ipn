<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> | NexoTalento</title>
<?php if (isset($descripcion)): ?>
  <meta name="description" content="<?= e($descripcion) ?>">
<?php endif; ?>
  <link rel="icon" href="<?= url('assets/img/logo.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap">
  <link rel="stylesheet" href="<?= url('assets/css/base.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/componentes.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/' . $entidad . '.css') ?>">
<?php if ($modales): ?>
  <script src="<?= url('assets/js/modales.js') ?>" defer></script>
<?php endif; ?>
</head>
<body>
  <main>
<?php parcial($entidad === 'publico' ? 'encabezado-publico' : 'encabezado-cuenta', ['cuenta' => $cuenta, 'actual' => $actual ?? '']); ?>
<?php if ($aviso !== null): ?>
    <p role="status" data-tipo="<?= e($aviso['tipo']) ?>"><?= e($aviso['mensaje']) ?></p>
<?php endif; ?>
