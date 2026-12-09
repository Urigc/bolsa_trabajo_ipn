      <form action="<?= url('admin/unidades.php') ?>" method="post">
<?php parcial('errores', ['errores' => $errores, 'nivel' => 3]); ?>
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="guardar-unidad">
        <input type="hidden" name="unidad_id" value="<?= valor($valores, 'id') ?>">
        <label>Nombre oficial
          <input type="text" name="nombre" value="<?= valor($valores, 'nombre') ?>" maxlength="150" required>
        </label>
        <label>Siglas
          <input type="text" name="siglas" value="<?= valor($valores, 'siglas') ?>" maxlength="10" required>
        </label>
        <label>Año de fundación
          <input type="number" name="anio_fundacion" value="<?= valor($valores, 'anio_fundacion') ?>" min="1800" max="<?= date('Y') ?>">
        </label>
        <label>Ubicación
          <input type="text" name="ubicacion" value="<?= valor($valores, 'ubicacion') ?>" maxlength="255" placeholder="Zacatenco, Ciudad de México">
        </label>
        <label>Descripción
          <textarea name="descripcion" maxlength="2000"><?= valor($valores, 'descripcion') ?></textarea>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit"><?= isset($valores['id']) ? 'Guardar cambios' : 'Registrar unidad' ?></button></p>
      </form>
