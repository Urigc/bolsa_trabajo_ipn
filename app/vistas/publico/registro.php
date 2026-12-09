<?php

use NexoTalento\Presentacion\Etiquetas;

parcial('inicio', [
    'titulo' => 'Crear cuenta de estudiante',
    'descripcion' => 'Crea tu perfil en NexoTalento y descubre las vacantes más afines a tu formación.',
    'entidad' => 'publico',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'registro',
]); ?>
    <section id="registro" aria-labelledby="titulo-registro">
      <h1 id="titulo-registro">Crea tu cuenta</h1>
      <p>Con tu perfil completo, NexoTalento calcula tu afinidad con cada vacante y te muestra primero las que más te convienen.</p>
      <nav class="pestanas" aria-label="Tipo de cuenta">
        <ul>
          <li><a href="<?= url('registro.php') ?>" aria-current="page">Soy estudiante o egresado</a></li>
          <li><a href="<?= url('registro-empresa.php') ?>">Soy empresa</a></li>
        </ul>
      </nav>

      <form class="panel" action="<?= url('registro.php') ?>" method="post" enctype="multipart/form-data">
<?php parcial('errores', ['errores' => $errores]); ?>
        <?= campo_token() ?>
        <fieldset>
          <legend>Datos de acceso</legend>
          <label class="campo-completo">Correo electrónico
            <input type="email" name="correo" value="<?= valor($valores, 'correo') ?>" maxlength="150" placeholder="nombre@alumno.ipn.mx" autocomplete="email" required>
            <small>Usa tu correo institucional para que las empresas te identifiquen como estudiante del IPN.</small>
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
          <legend>Datos personales</legend>
          <label>Nombre o nombres
            <input type="text" name="nombre" value="<?= valor($valores, 'nombre') ?>" maxlength="100" autocomplete="given-name" required>
          </label>
          <label>Apellidos
            <input type="text" name="apellidos" value="<?= valor($valores, 'apellidos') ?>" maxlength="120" autocomplete="family-name" required>
          </label>
          <label>Fecha de nacimiento
            <input type="date" name="fecha_nacimiento" value="<?= valor($valores, 'fecha_nacimiento') ?>" autocomplete="bday" required>
          </label>
          <label>Sexo
            <select name="sexo">
<?php foreach (Etiquetas::SEXOS as $clave => $texto): ?>
              <option value="<?= e($clave) ?>"<?= elegido($clave, $valores['sexo'] ?? 'NO_ESPECIFICA') ?>><?= e($texto) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>Teléfono de contacto
            <input type="tel" name="telefono" value="<?= valor($valores, 'telefono') ?>" maxlength="20" placeholder="55 1234 5678" autocomplete="tel">
          </label>
          <label>Fotografía de perfil
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
            <small>JPG, PNG o WebP de hasta 2 MB.</small>
          </label>
        </fieldset>

        <fieldset>
          <legend>Datos académicos</legend>
          <label class="campo-completo">Unidad académica y carrera
            <select name="carrera_id" required>
              <option value="">Selecciona tu carrera</option>
<?php foreach ($carreras as $unidad => $opciones): ?>
              <optgroup label="<?= e($unidad) ?>">
<?php foreach ($opciones as $carrera): ?>
                <option value="<?= (int) $carrera['id'] ?>"<?= elegido($carrera['id'], $valores['carrera_id'] ?? '') ?>><?= e($carrera['nombre']) ?></option>
<?php endforeach; ?>
              </optgroup>
<?php endforeach; ?>
            </select>
          </label>
          <label>Número de boleta
            <input type="text" name="no_boleta" value="<?= valor($valores, 'no_boleta') ?>" maxlength="10" pattern="[0-9]{10}" inputmode="numeric" placeholder="2022630123">
            <small>10 dígitos. Opcional.</small>
          </label>
          <label>Semestre actual
            <input type="number" name="semestre_actual" value="<?= valor($valores, 'semestre_actual') ?>" min="1" max="15" required>
          </label>
        </fieldset>

        <p>
          <label><input type="checkbox" name="acepta_terminos" value="1" required>Acepto los términos de uso y el aviso de privacidad</label>
          <button type="button" class="boton-texto" data-abrir="terminos">Leer términos y aviso de privacidad</button>
          <button type="submit">Crear cuenta</button>
        </p>
      </form>

      <aside class="panel" aria-labelledby="titulo-beneficios">
        <h2 id="titulo-beneficios">Lo que obtienes</h2>
        <ul>
          <li><strong>Afinidad con cada vacante</strong>Sabes qué tanto encajas antes de postularte.</li>
          <li><strong>Seguimiento de postulaciones</strong>Cada cambio de etapa queda registrado en tu panel.</li>
          <li><strong>Visibilidad ante empresas</strong>Tu perfil puede aparecer como candidato sugerido en vacantes afines.</li>
        </ul>
      </aside>
    </section>

<?php parcial('terminos'); ?>
<?php parcial('fin'); ?>
