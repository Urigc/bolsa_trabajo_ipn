<?php

use NexoTalento\Presentacion\Etiquetas;

parcial('inicio', [
    'titulo' => 'Registrar empresa',
    'descripcion' => 'Registra tu empresa en NexoTalento para publicar vacantes dirigidas a estudiantes del IPN.',
    'entidad' => 'publico',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'registro',
]); ?>
    <section id="registro" aria-labelledby="titulo-registro">
      <h1 id="titulo-registro">Registra tu empresa</h1>
      <p>Publica vacantes y prácticas profesionales para estudiantes y egresados. La administración valida cada registro antes de su primera publicación.</p>
      <nav class="pestanas" aria-label="Tipo de cuenta">
        <ul>
          <li><a href="<?= url('registro.php') ?>">Soy estudiante o egresado</a></li>
          <li><a href="<?= url('registro-empresa.php') ?>" aria-current="page">Soy empresa</a></li>
        </ul>
      </nav>

      <form class="panel" action="<?= url('registro-empresa.php') ?>" method="post" enctype="multipart/form-data">
<?php parcial('errores', ['errores' => $errores]); ?>
        <?= campo_token() ?>
        <fieldset>
          <legend>Datos de acceso</legend>
          <label class="campo-completo">Correo corporativo
            <input type="email" name="correo" value="<?= valor($valores, 'correo') ?>" maxlength="150" placeholder="reclutamiento@empresa.com" autocomplete="email" required>
            <small>Un dominio propio de la empresa agiliza la validación.</small>
          </label>
          <label>Contraseña
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <small>Mínimo 8 caracteres.</small>
          </label>
          <label>Confirma tu contraseña
            <input type="password" name="password_confirmacion" minlength="8" maxlength="72" autocomplete="new-password" required>
          </label>
        </fieldset>

        <fieldset>
          <legend>Datos de la empresa</legend>
          <label>Nombre comercial
            <input type="text" name="nombre_comercial" value="<?= valor($valores, 'nombre_comercial') ?>" maxlength="150" autocomplete="organization" required>
          </label>
          <label>Razón social
            <input type="text" name="razon_social" value="<?= valor($valores, 'razon_social') ?>" maxlength="150" required>
          </label>
          <label>RFC
            <input type="text" name="rfc" value="<?= valor($valores, 'rfc') ?>" minlength="12" maxlength="12" pattern="[A-Za-zÑñ&amp;]{3}[0-9]{6}[A-Za-z0-9]{3}" required>
            <small>12 caracteres de persona moral.</small>
          </label>
          <label>Giro o sector
            <select name="sector_giro" required>
              <option value="">Selecciona un sector</option>
<?php foreach (Etiquetas::SECTORES as $sector): ?>
              <option<?= elegido($sector, $valores['sector_giro'] ?? '') ?>><?= e($sector) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>Tamaño de la empresa
            <select name="tamano_empresa" required>
              <option value="">Número de colaboradores</option>
<?php foreach (Etiquetas::TAMANOS_EMPRESA as $clave => $texto): ?>
              <option value="<?= e($clave) ?>"<?= elegido($clave, $valores['tamano_empresa'] ?? '') ?>><?= e($texto) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>Sitio web
            <input type="url" name="sitio_web" value="<?= valor($valores, 'sitio_web') ?>" maxlength="255" placeholder="https://empresa.com" autocomplete="url">
          </label>
          <label class="campo-completo">Ubicación
            <input type="text" name="ubicacion" value="<?= valor($valores, 'ubicacion') ?>" maxlength="255" placeholder="Calle, colonia, alcaldía y ciudad" autocomplete="address-line1" required>
          </label>
        </fieldset>

        <fieldset>
          <legend>Contacto de reclutamiento</legend>
          <label>Teléfono de contacto
            <input type="tel" name="telefono_contacto" value="<?= valor($valores, 'telefono_contacto') ?>" maxlength="15" autocomplete="tel" required>
          </label>
          <label>Logotipo
            <input type="file" name="logotipo" accept="image/jpeg,image/png,image/webp">
            <small>JPG, PNG o WebP de hasta 2 MB.</small>
          </label>
        </fieldset>

        <p>
          <label><input type="checkbox" name="acepta_terminos" value="1" required>Acepto los términos de uso y el aviso de privacidad</label>
          <button type="button" class="boton-texto" data-abrir="terminos">Leer términos y aviso de privacidad</button>
          <button type="submit">Enviar registro</button>
        </p>
      </form>

      <aside class="panel" aria-labelledby="titulo-validacion">
        <h2 id="titulo-validacion">Cómo se valida tu empresa</h2>
        <ul>
          <li><strong>Revisión de datos fiscales</strong>La administración confirma tu RFC y tu razón social.</li>
          <li><strong>Confirmación del contacto</strong>Verificamos el correo y el teléfono del responsable.</li>
          <li><strong>Insignia de empresa verificada</strong>Al aprobarse, puedes publicar y tus vacantes muestran la insignia a los estudiantes.</li>
        </ul>
      </aside>
    </section>

<?php parcial('terminos'); ?>
<?php parcial('fin'); ?>
