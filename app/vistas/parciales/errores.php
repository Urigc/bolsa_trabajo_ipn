<?php if ($errores !== []): ?>
        <section role="alert" aria-labelledby="errores-formulario">
          <h<?= $nivel ?? 2 ?> id="errores-formulario">Revisa lo siguiente</h<?= $nivel ?? 2 ?>>
          <ul>
<?php foreach ($errores as $error): ?>
            <li><?= e($error) ?></li>
<?php endforeach; ?>
          </ul>
        </section>
<?php endif; ?>
