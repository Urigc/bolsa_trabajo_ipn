<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Vista;
use NexoTalento\Repositorios\AcademicoRepositorio;

require __DIR__ . '/app/arranque.php';

Vista::pagina('publico/inicio', [
    'unidades' => (new AcademicoRepositorio())->unidadesParticipantes(),
]);
