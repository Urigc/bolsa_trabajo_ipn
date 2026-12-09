<?php

declare(strict_types=1);

namespace NexoTalento\Presentacion;

final class Etiquetas
{
    public const MODALIDADES = [
        'PRESENCIAL' => 'Presencial',
        'HIBRIDO' => 'Híbrido',
        'REMOTO' => 'Remoto',
    ];

    public const JORNADAS = [
        'BECARIO_PRACTICAS' => 'Becario o prácticas',
        'MEDIO_TIEMPO' => 'Medio tiempo',
        'TIEMPO_COMPLETO' => 'Tiempo completo',
    ];

    public const ESTADOS_VACANTE = [
        'ABIERTA' => 'Activa',
        'PAUSADA' => 'Pausada',
        'CERRADA' => 'Cerrada',
    ];

    public const ESTATUS_POSTULACION = [
        'ENVIADA' => 'Enviada',
        'EN_REVISION' => 'En revisión',
        'ENTREVISTA' => 'Entrevista',
        'SELECCIONADO' => 'Seleccionado',
        'RECHAZADA' => 'No seleccionado',
        'RETIRADA' => 'Retirada',
    ];

    public const ESTATUS_EDITABLES = [
        'EN_REVISION' => 'En revisión',
        'ENTREVISTA' => 'Entrevista',
        'SELECCIONADO' => 'Seleccionado',
        'RECHAZADA' => 'Descartado',
    ];

    public const ETAPAS = [
        'ENVIADA' => 'Enviada',
        'EN_REVISION' => 'En revisión',
        'ENTREVISTA' => 'Entrevista',
        'SELECCIONADO' => 'Selección',
    ];

    public const MENSAJES_ESTATUS = [
        'ENVIADA' => 'La empresa aún no revisa tu postulación. Te avisaremos aquí cuando cambie de etapa.',
        'EN_REVISION' => 'La empresa está revisando tu perfil y tu nota de presentación.',
        'ENTREVISTA' => 'La empresa quiere entrevistarte. Revisa tu correo para conocer la fecha y el formato.',
        'SELECCIONADO' => 'La empresa te eligió para la vacante. Espera su contacto para los siguientes pasos.',
        'RECHAZADA' => 'La empresa continuó con otros candidatos. Revisa las vacantes con mayor afinidad en tu feed.',
        'RETIRADA' => 'Retiraste esta postulación. La empresa ya no ve tu perfil en su lista de candidatos.',
    ];

    public const ESTADOS_CSS = [
        'ABIERTA' => 'activa',
        'PAUSADA' => 'pausada',
        'CERRADA' => 'cerrada',
        'ENVIADA' => 'enviada',
        'EN_REVISION' => 'revision',
        'ENTREVISTA' => 'entrevista',
        'SELECCIONADO' => 'seleccionado',
        'RECHAZADA' => 'rechazada',
        'RETIRADA' => 'retirada',
    ];

    public const SEXOS = [
        'NO_ESPECIFICA' => 'Prefiero no especificar',
        'FEMENINO' => 'Femenino',
        'MASCULINO' => 'Masculino',
    ];

    public const TAMANOS_EMPRESA = [
        '1_10' => 'De 1 a 10',
        '11_50' => 'De 11 a 50',
        '51_250' => 'De 51 a 250',
        'MAS_250' => 'Más de 250',
    ];

    public const SECTORES = [
        'Tecnología y software',
        'Finanzas y banca',
        'Manufactura e industria',
        'Salud y farmacéutica',
        'Consultoría y servicios profesionales',
        'Logística y comercio exterior',
        'Educación',
        'Gobierno y sector público',
        'Otro sector',
    ];

    public const NIVELES_DOMINIO = [
        1 => '1, básico',
        2 => '2, en desarrollo',
        3 => '3, intermedio',
        4 => '4, avanzado',
        5 => '5, experto',
    ];

    public const NAVEGACION = [
        'ESTUDIANTE' => [
            'feed' => ['estudiante/feed.php', 'Vacantes'],
            'postulaciones' => ['estudiante/postulaciones.php', 'Mis postulaciones'],
            'perfil' => ['estudiante/perfil.php', 'Mi perfil'],
        ],
        'EMPRESA' => [
            'vacantes' => ['empresa/vacantes.php', 'Mis vacantes'],
            'publicar' => ['empresa/publicar-vacante.php', 'Publicar vacante'],
            'planes' => ['empresa/planes.php', 'Planes de estudio'],
        ],
        'ADMIN' => [
            'unidades' => ['admin/unidades.php', 'Unidades académicas'],
            'carreras' => ['admin/carreras.php', 'Carreras'],
            'empresas' => ['admin/empresas.php', 'Empresas'],
            'habilidades' => ['admin/habilidades.php', 'Habilidades'],
        ],
    ];
}
