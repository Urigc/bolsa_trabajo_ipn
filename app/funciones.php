<?php

declare(strict_types=1);

use NexoTalento\Nucleo\Ruta;
use NexoTalento\Nucleo\Vista;
use NexoTalento\Seguridad\Sesion;

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function url(string $ruta = '', array $parametros = []): string
{
    $parametros = array_filter($parametros, static fn (mixed $valor): bool => $valor !== null && $valor !== '' && $valor !== []);

    return e(Ruta::url($ruta) . ($parametros === [] ? '' : '?' . http_build_query($parametros)));
}

function parcial(string $nombre, array $datos = []): void
{
    Vista::mostrar('parciales/' . $nombre, $datos);
}

function campo_token(): string
{
    return '<input type="hidden" name="token" value="' . e(Sesion::token()) . '">';
}

function moneda(float|int|string $cantidad): string
{
    return '$' . number_format((float) $cantidad, 0, '.', ',') . ' MXN';
}

function porcentaje(float|int|string|null $valor): string
{
    return (string) round((float) $valor) . ' %';
}

function fecha_larga(?string $fecha): string
{
    if ($fecha === null || $fecha === '') {
        return 'Sin fecha';
    }

    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $momento = new DateTimeImmutable($fecha);

    return $momento->format('j') . ' de ' . $meses[(int) $momento->format('n') - 1] . ' de ' . $momento->format('Y');
}

function hace(string $fecha): string
{
    $dias = (int) (new DateTimeImmutable('today'))->diff((new DateTimeImmutable($fecha))->setTime(0, 0))->days;

    return match (true) {
        $dias === 0 => 'Hoy',
        $dias === 1 => 'Ayer',
        $dias < 7 => "Hace {$dias} días",
        $dias < 14 => 'Hace 1 semana',
        $dias < 60 => 'Hace ' . intdiv($dias, 7) . ' semanas',
        default => fecha_larga($fecha),
    };
}

function iniciales(string ...$partes): string
{
    $letras = '';

    foreach ($partes as $parte) {
        $palabra = trim($parte);

        if ($palabra !== '') {
            $letras .= mb_strtoupper(mb_substr($palabra, 0, 1));
        }
    }

    return mb_substr($letras, 0, 2);
}

function plural(int|string $cantidad, string $singular, string $plural): string
{
    return (int) $cantidad . ' ' . ((int) $cantidad === 1 ? $singular : $plural);
}

function semestre(int|string $numero): string
{
    return $numero . '.º semestre';
}

function marcado(bool $condicion): string
{
    return $condicion ? ' checked' : '';
}

function elegido(mixed $valor, mixed $actual): string
{
    return (string) $valor === (string) $actual ? ' selected' : '';
}

function valor(array $datos, string $clave): string
{
    return e($datos[$clave] ?? '');
}

function archivo_url(?string $ruta): string
{
    return $ruta === null || $ruta === '' ? '' : e(rtrim((string) getenv('SUPABASE_URL'), '/') . '/storage/v1/object/public/' . $ruta);
}
