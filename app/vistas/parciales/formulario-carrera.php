      <form action="<?= url('admin/carreras.php', ['unidad' => $unidad['id']]) ?>" method="post">
<?php parcial('errores', ['errores' => $errores, 'nivel' => 3]); ?>
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="guardar-carrera">
        <input type="hidden" name="carrera_id" value="<?= valor($valores, 'id') ?>">
        <label>Nombre oficial
          <input type="text" name="nombre" value="<?= valor($valores, 'nombre') ?>" maxlength="150" required>
        </label>
        <label>Área del conocimiento
          <select name="area_id" required>
            <option value="">Selecciona un área</option>
<?php foreach ($areas as $area): ?>
            <option value="<?= (int) $area['id'] ?>"<?= elegido($area['id'], $valores['area_id'] ?? '') ?>><?= e($area['nombre']) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <label>Perfil de ingreso
          <textarea name="perfil_ingreso" maxlength="3000" required><?= valor($valores, 'perfil_ingreso') ?></textarea>
        </label>
        <label>Perfil de egreso
          <textarea name="perfil_egreso" maxlength="3000" required><?= valor($valores, 'perfil_egreso') ?></textarea>
        </label>
        <label>Enlace al plan de estudios
          <input type="url" name="plan_estudios_url" value="<?= valor($valores, 'plan_estudios_url') ?>" maxlength="500" placeholder="https://">
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit"><?= isset($valores['id']) ? 'Guardar cambios' : 'Agregar carrera' ?></button></p>
      </form>
