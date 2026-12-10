<?php

use NexoTalento\Presentacion\Etiquetas;

parcial('inicio', [
    'titulo' => 'Mi perfil',
    'entidad' => 'estudiante',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'perfil',
]); ?>
    <section id="perfil" aria-labelledby="titulo-pagina">
      <div id="tarjeta" class="panel">
<?php parcial('avatar', ['foto' => $perfil['foto_url'], 'texto' => $cuenta['titulo']]); ?>
        <h1 id="titulo-pagina"><?= e($perfil['nombre'] . ' ' . $perfil['apellidos']) ?></h1>
        <p><?= e($perfil['nombre_carrera']) ?></p>
        <label>Perfil completo al <?= (int) $perfil['completitud'] ?> %
          <progress max="100" value="<?= (int) $perfil['completitud'] ?>"><?= (int) $perfil['completitud'] ?> %</progress>
          <small><?= e($perfil['sugerencia'] ?? 'Tu perfil está completo. Mantenlo actualizado.') ?></small>
        </label>
        <dl>
          <div><dt>Unidad académica</dt><dd><?= e($perfil['nombre_unidad']) ?></dd></div>
          <div><dt>Semestre actual</dt><dd><?= semestre($perfil['semestre_actual']) ?></dd></div>
          <div><dt>Correo</dt><dd><?= e($perfil['correo']) ?></dd></div>
          <div><dt>Teléfono</dt><dd><?= e($perfil['telefono'] ?? 'Sin registrar') ?></dd></div>
          <div><dt>Boleta</dt><dd><?= e($perfil['no_boleta'] ?? 'Sin registrar') ?></dd></div>
          <div><dt>Edad</dt><dd><?= (int) $perfil['edad'] ?> años</dd></div>
        </dl>
        <p><button type="button" data-abrir="editar-datos">Editar datos</button></p>
      </div>

      <section id="competencias" aria-label="Perfil profesional">
        <section class="panel" aria-labelledby="titulo-resumen">
          <h2 id="titulo-resumen">Resumen profesional</h2>
          <p><?= e($perfil['resumen_profesional'] ?? 'Aún no escribes tu resumen. Cuéntales a las empresas en qué te enfocas y qué proyectos has hecho.') ?></p>
        </section>

        <section id="habilidades" class="panel" aria-labelledby="titulo-habilidades">
          <h2 id="titulo-habilidades">Habilidades</h2>
          <p>Nivel de dominio autodeclarado, de 1 a 5. Representan el 60 % de tu afinidad con cada vacante.</p>
          <p><button type="button" class="boton-secundario" data-abrir="guardar-habilidad">Agregar o ajustar</button><?php if ($habilidades !== []): ?><button type="button" class="boton-texto" data-abrir="quitar-habilidad">Quitar una habilidad</button><?php endif; ?></p>
<?php if ($habilidades === []): ?>
          <p class="vacio">Agrega al menos una habilidad para que el feed calcule tu afinidad.</p>
<?php else: ?>
          <ul>
<?php foreach ($habilidades as $habilidad): ?>
            <li><?= e($habilidad['nombre']) ?> <small><?= (int) $habilidad['nivel_dominio'] ?> de 5</small><meter min="1" max="5" value="<?= (int) $habilidad['nivel_dominio'] ?>"><?= (int) $habilidad['nivel_dominio'] ?> de 5</meter></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="titulo-tecnologias">
          <h2 id="titulo-tecnologias">Tecnologías</h2>
          <p>Lenguajes, frameworks y herramientas que usas con soltura. Representan el 40 % de tu afinidad.</p>
          <p><button type="button" class="boton-secundario" data-abrir="editar-tecnologias">Editar tecnologías</button></p>
<?php if ($tecnologias === []): ?>
          <p class="vacio">Aún no registras tecnologías.</p>
<?php else: ?>
          <ul class="etiquetas">
<?php foreach ($tecnologias as $tecnologia): ?>
            <li data-tipo="cumple"><?= e($tecnologia['nombre']) ?></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </section>

        <section id="certificaciones" class="panel" aria-labelledby="titulo-certificaciones">
          <h2 id="titulo-certificaciones">Certificaciones</h2>
          <p>Cursos y constancias con documento probatorio. Las empresas los ven cuando revisan tu postulación.</p>
          <p><button type="button" class="boton-secundario" data-abrir="agregar-certificacion">Agregar certificación</button><?php if ($certificaciones !== []): ?><button type="button" class="boton-texto" data-abrir="quitar-certificacion">Quitar una certificación</button><?php endif; ?></p>
<?php if ($certificaciones === []): ?>
          <p class="vacio">Aún no agregas certificaciones.</p>
<?php else: ?>
          <ul>
<?php foreach ($certificaciones as $certificacion): ?>
            <li><strong><?= e($certificacion['titulo']) ?></strong><small><?= e($certificacion['institucion_emisora']) ?><?= $certificacion['fecha_emision'] === null ? '' : ', ' . fecha_larga($certificacion['fecha_emision']) ?></small><a href="<?= url('certificacion.php', ['id' => $certificacion['id']]) ?>">Ver documento</a></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </section>
      </section>
    </section>

    <dialog id="editar-datos" aria-labelledby="titulo-editar"<?= $dialogo === 'editar-datos' ? ' data-abierto' : '' ?>>
      <h2 id="titulo-editar">Editar datos</h2>
      <p>Mantén actualizado tu semestre para que el feed muestre las vacantes para las que eres elegible.</p>
      <form action="<?= url('estudiante/perfil.php') ?>" method="post" enctype="multipart/form-data">
<?php parcial('errores', ['errores' => $dialogo === 'editar-datos' ? $errores : [], 'nivel' => 3]); ?>
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="editar-datos">
        <fieldset>
          <legend>Datos de contacto y académicos</legend>
          <label>Semestre actual
            <input type="number" name="semestre_actual" min="1" max="15" value="<?= valor($formulario, 'semestre_actual') ?>" required>
          </label>
          <label>Teléfono
            <input type="tel" name="telefono" maxlength="20" value="<?= valor($formulario, 'telefono') ?>" autocomplete="tel">
          </label>
          <label>Número de boleta
            <input type="text" name="no_boleta" maxlength="10" pattern="[0-9]{10}" inputmode="numeric" value="<?= valor($formulario, 'no_boleta') ?>">
          </label>
          <label>Fotografía de perfil
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
          </label>
          <label>Resumen profesional
            <textarea name="resumen_profesional" maxlength="3000"><?= valor($formulario, 'resumen_profesional') ?></textarea>
          </label>
        </fieldset>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit">Guardar cambios</button></p>
      </form>
    </dialog>

    <dialog id="guardar-habilidad" aria-labelledby="titulo-agregar"<?= $dialogo === 'guardar-habilidad' ? ' data-abierto' : '' ?>>
      <h2 id="titulo-agregar">Agregar o ajustar una habilidad</h2>
      <p>Elige una habilidad del catálogo institucional e indica tu nivel. Si ya la tienes, se actualiza el nivel.</p>
      <form action="<?= url('estudiante/perfil.php') ?>" method="post">
<?php parcial('errores', ['errores' => $dialogo === 'guardar-habilidad' ? $errores : [], 'nivel' => 3]); ?>
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="guardar-habilidad">
        <label>Habilidad
          <select name="habilidad_id" required>
            <option value="">Selecciona una habilidad</option>
<?php foreach ($catalogoHabilidades as $area => $opciones): ?>
            <optgroup label="<?= e($area) ?>">
<?php foreach ($opciones as $opcion): ?>
              <option value="<?= (int) $opcion['id'] ?>"<?= elegido($opcion['id'], $valores['habilidad_id'] ?? '') ?>><?= e($opcion['nombre']) ?></option>
<?php endforeach; ?>
            </optgroup>
<?php endforeach; ?>
          </select>
        </label>
        <label>Nivel de dominio
          <select name="nivel_dominio" required>
            <option value="">Selecciona un nivel</option>
<?php foreach (Etiquetas::NIVELES_DOMINIO as $nivel => $texto): ?>
            <option value="<?= $nivel ?>"<?= elegido($nivel, $valores['nivel_dominio'] ?? '') ?>><?= e($texto) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit">Guardar habilidad</button></p>
      </form>
    </dialog>
<?php if ($habilidades !== []): ?>

    <dialog id="quitar-habilidad" aria-labelledby="titulo-quitar-habilidad">
      <h2 id="titulo-quitar-habilidad">Quitar una habilidad</h2>
      <p>La habilidad deja de contar en tu afinidad con las vacantes.</p>
      <form action="<?= url('estudiante/perfil.php') ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="quitar-habilidad">
        <label>Habilidad
          <select name="habilidad_id" required>
            <option value="">Selecciona una habilidad</option>
<?php foreach ($habilidades as $habilidad): ?>
            <option value="<?= (int) $habilidad['id'] ?>"><?= e($habilidad['nombre']) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit" class="boton-peligro">Quitar habilidad</button></p>
      </form>
    </dialog>
<?php endif; ?>

    <dialog id="editar-tecnologias" aria-labelledby="titulo-tecnologias-dialogo">
      <h2 id="titulo-tecnologias-dialogo">Editar tecnologías</h2>
      <p>Marca las tecnologías que usas con soltura. Las que desmarques se quitan de tu perfil.</p>
      <form action="<?= url('estudiante/perfil.php') ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="editar-tecnologias">
<?php foreach ($catalogoTecnologias as $categoria => $opciones): ?>
        <fieldset>
          <legend><?= e($categoria) ?></legend>
<?php foreach ($opciones as $opcion): ?>
          <label><input type="checkbox" name="tecnologias[]" value="<?= (int) $opcion['id'] ?>"<?= marcado(in_array($opcion['id'], $tecnologiasPropias, true)) ?>><?= e($opcion['nombre']) ?></label>
<?php endforeach; ?>
        </fieldset>
<?php endforeach; ?>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit">Guardar tecnologías</button></p>
      </form>
    </dialog>

    <dialog id="agregar-certificacion" aria-labelledby="titulo-certificacion"<?= $dialogo === 'agregar-certificacion' ? ' data-abierto' : '' ?>>
      <h2 id="titulo-certificacion">Agregar certificación</h2>
      <p>Adjunta la constancia en PDF, JPG o PNG de hasta 5 MB.</p>
      <form action="<?= url('estudiante/perfil.php') ?>" method="post" enctype="multipart/form-data">
<?php parcial('errores', ['errores' => $dialogo === 'agregar-certificacion' ? $errores : [], 'nivel' => 3]); ?>
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="agregar-certificacion">
        <label>Título
          <input type="text" name="titulo" maxlength="180" value="<?= valor($valores, 'titulo') ?>" required>
        </label>
        <label>Institución emisora
          <input type="text" name="institucion_emisora" maxlength="150" value="<?= valor($valores, 'institucion_emisora') ?>" required>
        </label>
        <label>Fecha de emisión
          <input type="date" name="fecha_emision" max="<?= date('Y-m-d') ?>" value="<?= valor($valores, 'fecha_emision') ?>">
        </label>
        <label>Documento probatorio
          <input type="file" name="archivo" accept="application/pdf,image/jpeg,image/png" required>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit">Agregar certificación</button></p>
      </form>
    </dialog>
<?php if ($certificaciones !== []): ?>

    <dialog id="quitar-certificacion" aria-labelledby="titulo-quitar-certificacion">
      <h2 id="titulo-quitar-certificacion">Quitar una certificación</h2>
      <p>Se elimina la certificación y su documento. Esta acción no se puede deshacer.</p>
      <form action="<?= url('estudiante/perfil.php') ?>" method="post">
        <?= campo_token() ?>
        <input type="hidden" name="accion" value="quitar-certificacion">
        <label>Certificación
          <select name="certificacion_id" required>
            <option value="">Selecciona una certificación</option>
<?php foreach ($certificaciones as $certificacion): ?>
            <option value="<?= (int) $certificacion['id'] ?>"><?= e($certificacion['titulo']) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <p><button class="boton boton-secundario" formmethod="dialog" formnovalidate value="cancelar">Cancelar</button><button type="submit" class="boton-peligro">Quitar certificación</button></p>
      </form>
    </dialog>
<?php endif; ?>
<?php parcial('fin'); ?>
