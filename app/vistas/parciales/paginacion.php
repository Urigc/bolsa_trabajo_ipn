<?php if ($paginas > 1): ?>
        <nav aria-label="Paginación">
          <ul>
<?php if ($pagina > 1): ?>
            <li><a href="<?= url($ruta, ['pagina' => $pagina - 1] + $parametros) ?>">Anterior</a></li>
<?php endif; ?>
<?php for ($numero = max(1, $pagina - 2); $numero <= min($paginas, $pagina + 2); $numero++): ?>
            <li><a href="<?= url($ruta, ['pagina' => $numero] + $parametros) ?>"<?= $numero === $pagina ? ' aria-current="page"' : '' ?>><?= $numero ?></a></li>
<?php endfor; ?>
<?php if ($pagina < $paginas): ?>
            <li><a href="<?= url($ruta, ['pagina' => $pagina + 1] + $parametros) ?>">Siguiente</a></li>
<?php endif; ?>
          </ul>
        </nav>
<?php endif; ?>
