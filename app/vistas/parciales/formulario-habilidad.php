      <form action="<?= url('admin/habilidades.php', ['area' => $areaId ?: null, 'pagina' => $pagina > 1 ? $pagina : null]) ?>" method="post">
<?php parcial('errores', ['errores' => $errores, 'nivel' => 3]); ?>
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="guardar-habilidad">
        <input type="hidden" name="habilidad_id" value="<?= valor($valores, 'id') ?>">
        <label>Nombre de la habilidad
          <input type="text" name="nombre" value="<?= valor($valores, 'nombre') ?>" minlength="3" maxlength="150" required>
        </label>
        <label>Área del conocimiento
          <select name="area_id" required>
            <option value="">Selecciona un área</option>
<?php foreach ($areas as $area): ?>
            <option value="<?= (int) $area['id'] ?>"<?= elegido($area['id'], $valores['area_id'] ?? '') ?>><?= e($area['nombre']) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <label>Descripción
          <textarea name="descripcion" maxlength="1000"><?= valor($valores, 'descripcion') ?></textarea>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit"><?= isset($valores['id']) ? 'Guardar cambios' : 'Agregar habilidad' ?></button></p>
      </form>
