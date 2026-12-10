<?php

declare(strict_types=1);

return [
    'aplicacion' => [
        'depuracion' => getenv('NEXO_DEPURACION') === '1',
        'zona_horaria' => 'America/Mexico_City',
        'por_pagina' => 10,
        'umbral_sugeridos' => 40.0,
        'minimo_habilidades_area' => 10,
    ],
    'cargas' => [
        'directorio' => dirname(__DIR__) . '/cargas',
        'url' => 'cargas',
        'imagen_maxima' => 2 * 1024 * 1024,
        'documento_maximo' => 5 * 1024 * 1024,
    ],
];
