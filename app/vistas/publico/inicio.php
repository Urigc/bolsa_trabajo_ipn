<?php parcial('inicio', [
    'titulo' => 'Bolsa de trabajo del IPN',
    'descripcion' => 'NexoTalento conecta a estudiantes y egresados del IPN con vacantes afines a su perfil.',
    'entidad' => 'publico',
    'cuenta' => $cuenta,
    'modales' => $modales,
    'aviso' => $aviso,
    'actual' => 'inicio',
]); ?>
    <section id="presentacion" aria-labelledby="titulo-principal">
      <hgroup>
        <h1 id="titulo-principal">Del aula a la industria, con la vacante que encaja contigo</h1>
        <p>NexoTalento compara tus habilidades con los requisitos de cada vacante y te dice qué tan afín eres antes de postularte. Las empresas, verificadas por la institución, encuentran talento por lo que sabe hacer.</p>
      </hgroup>
      <p><a class="boton" href="<?= url('registro.php') ?>">Crear cuenta de estudiante</a><a class="boton boton-secundario" href="<?= url('registro-empresa.php') ?>">Publicar vacantes</a></p>
      <figure id="nexo">
        <article aria-label="Ejemplo de perfil de estudiante">
          <p><span class="avatar">TÚ</span>Perfil de estudiante</p>
          <h2>Tu perfil</h2>
          <p>Tu carrera, tu semestre y lo que sabes hacer</p>
          <ul class="etiquetas">
            <li data-tipo="cumple">JavaScript</li>
            <li data-tipo="cumple">SQL</li>
            <li data-tipo="cumple">Git</li>
            <li>Python</li>
          </ul>
        </article>
        <svg viewBox="0 0 600 72" aria-hidden="true">
          <path d="M200 4V28H270L300 56L330 28H400V68" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="200" cy="6" r="6" fill="currentColor"/>
          <circle cx="300" cy="56" r="5" fill="currentColor"/>
          <circle cx="400" cy="66" r="6" fill="currentColor"/>
        </svg>
        <article aria-label="Ejemplo de vacante">
          <p><span class="avatar">VC</span>Vacante publicada</p>
          <h2>Desarrollador web Jr.</h2>
          <p>Requiere JavaScript, SQL, Git y Docker</p>
          <p><strong>75 %</strong>de afinidad con tu perfil<meter min="0" max="100" value="75">75 %</meter></p>
        </article>
        <figcaption>Ejemplo ilustrativo: la afinidad se calcula con las habilidades y tecnologías que comparten tu perfil y la vacante.</figcaption>
      </figure>
    </section>

    <section id="demostracion" aria-labelledby="titulo-demostracion">
      <h2 id="titulo-demostracion">NexoTalento en funcionamiento</h2>
      <p>Un recorrido de dos minutos y medio por la plataforma: la portada, el perfil del estudiante, el feed de vacantes ordenado por afinidad y el panel de una empresa.</p>
      <figure>
        <video controls preload="metadata" playsinline width="1920" height="1080" poster="<?= url('assets/video/nexotalento-demostracion.jpg') ?>">
          <source src="<?= url('assets/video/nexotalento-demostracion.mp4') ?>" type="video/mp4">
          <p>Tu navegador no puede reproducir el video. <a href="<?= url('assets/video/nexotalento-demostracion.mp4') ?>">Descárgalo en formato MP4</a>.</p>
        </video>
        <figcaption>Video demostrativo de NexoTalento, 2:29 minutos.</figcaption>
      </figure>
    </section>

    <section id="como-funciona" aria-labelledby="titulo-como">
      <h2 id="titulo-como">Así funciona para los estudiantes</h2>
      <p>Tres pasos separan tu registro de tu primera entrevista.</p>
      <ol>
        <li>
          <h3>Crea tu perfil profesional</h3>
          <p>Registra tu carrera, tu semestre y las habilidades y tecnologías que dominas. Agrega tus certificaciones.</p>
        </li>
        <li>
          <h3>Revisa tu afinidad con cada vacante</h3>
          <p>El feed ordena las vacantes según qué tanto coinciden con tu perfil y te muestra qué requisitos te faltan.</p>
        </li>
        <li>
          <h3>Postúlate y da seguimiento</h3>
          <p>Envía tu postulación con una nota de presentación y consulta en qué etapa va: revisión, entrevista o selección.</p>
        </li>
      </ol>
    </section>

    <section id="empresas" aria-labelledby="titulo-empresas">
      <h2 id="titulo-empresas">Para empresas que buscan talento joven</h2>
      <p>Publica vacantes, prácticas profesionales y programas de becario dirigidos a estudiantes y egresados de las unidades académicas participantes.</p>
      <p><a class="boton" href="<?= url('registro-empresa.php') ?>">Registrar mi empresa</a></p>
      <ul>
        <li>
          <h3>Candidatos ordenados por afinidad</h3>
          <p>Cada postulante llega con su porcentaje de coincidencia, sus requisitos cumplidos y los que le faltan.</p>
        </li>
        <li>
          <h3>Requisitos en el lenguaje de los planes de estudio</h3>
          <p>Elige habilidades y tecnologías del catálogo institucional y consulta el perfil de egreso de cada carrera.</p>
        </li>
        <li>
          <h3>Cuenta verificada por la institución</h3>
          <p>La administración valida tu RFC y tus datos de contacto antes de que publiques. Los estudiantes ven tu insignia de empresa verificada.</p>
        </li>
      </ul>
    </section>

    <section id="unidades" aria-labelledby="titulo-unidades">
      <h2 id="titulo-unidades">Unidades académicas participantes</h2>
      <p>Las vacantes se clasifican por área del conocimiento para llegar a las carreras adecuadas.</p>
<?php if ($unidades === []): ?>
      <p class="vacio">Pronto anunciaremos las unidades académicas participantes.</p>
<?php else: ?>
      <ul>
<?php foreach ($unidades as $unidad): ?>
        <li>
          <abbr title="<?= e($unidad['nombre']) ?>"><?= e($unidad['siglas']) ?></abbr>
          <h3><?= e($unidad['nombre']) ?></h3>
          <p><?= e($unidad['carreras'] ?? 'Carreras en registro') ?></p>
          <p><?= (int) $unidad['vacantes_afines'] ?> <?= (int) $unidad['vacantes_afines'] === 1 ? 'vacante afín' : 'vacantes afines' ?></p>
        </li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>

    <section id="cierre" aria-labelledby="titulo-cierre">
      <h2 id="titulo-cierre">Tu próxima oportunidad empieza con un perfil completo</h2>
      <p>Crear tu cuenta toma menos de cinco minutos. Después, el feed te muestra primero las vacantes más afines a ti.</p>
      <p><a class="boton" href="<?= url('registro.php') ?>">Crear cuenta de estudiante</a><a class="boton boton-secundario" href="<?= url('login.php') ?>">Ya tengo cuenta</a></p>
    </section>
<?php parcial('fin', ['pieCompleto' => true]); ?>
