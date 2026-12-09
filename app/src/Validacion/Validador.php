<?php

declare(strict_types=1);

namespace NexoTalento\Validacion;

use DateTimeImmutable;

final class Validador
{
    private array $errores = [];

    public function __construct(private readonly array $entrada)
    {
    }

    public function texto(string $campo, string $etiqueta, int $maximo, bool $requerido = true, int $minimo = 0): ?string
    {
        $valor = $this->crudo($campo);

        if ($valor === '') {
            return $this->vacio($etiqueta, $requerido);
        }

        $longitud = mb_strlen($valor);

        if ($longitud > $maximo) {
            return $this->error("{$etiqueta} admite como máximo {$maximo} caracteres.");
        }

        if ($longitud < $minimo) {
            return $this->error("{$etiqueta} debe tener al menos {$minimo} caracteres.");
        }

        return $valor;
    }

    public function correo(string $campo, string $etiqueta, int $maximo = 150): ?string
    {
        $valor = $this->texto($campo, $etiqueta, $maximo);

        if ($valor !== null && filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            return $this->error("{$etiqueta} no tiene un formato válido.");
        }

        return $valor === null ? null : mb_strtolower($valor);
    }

    public function patron(string $campo, string $etiqueta, string $expresion, string $formato, int $maximo, bool $requerido = true): ?string
    {
        $valor = $this->texto($campo, $etiqueta, $maximo, $requerido);

        if ($valor !== null && preg_match($expresion, $valor) !== 1) {
            return $this->error("{$etiqueta} debe tener el formato {$formato}.");
        }

        return $valor;
    }

    public function url(string $campo, string $etiqueta, int $maximo, bool $requerido = false): ?string
    {
        $valor = $this->texto($campo, $etiqueta, $maximo, $requerido);

        if ($valor !== null && (filter_var($valor, FILTER_VALIDATE_URL) === false || !preg_match('#^https?://#i', $valor))) {
            return $this->error("{$etiqueta} debe ser una dirección que empiece con http:// o https://.");
        }

        return $valor;
    }

    public function entero(string $campo, string $etiqueta, int $minimo, int $maximo, bool $requerido = true): ?int
    {
        $valor = $this->crudo($campo);

        if ($valor === '') {
            return $this->vacio($etiqueta, $requerido);
        }

        $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimo, 'max_range' => $maximo]]);

        return $numero === false ? $this->error("{$etiqueta} debe ser un número entero entre {$minimo} y {$maximo}.") : $numero;
    }

    public function decimal(string $campo, string $etiqueta, float $minimo, float $maximo): ?float
    {
        $valor = $this->crudo($campo);

        if ($valor === '') {
            return $this->vacio($etiqueta, true);
        }

        $numero = filter_var($valor, FILTER_VALIDATE_FLOAT);

        if ($numero === false || $numero < $minimo || $numero > $maximo) {
            return $this->error("{$etiqueta} debe ser un número entre " . number_format($minimo) . ' y ' . number_format($maximo) . '.');
        }

        return round($numero, 2);
    }

    public function opcion(string $campo, string $etiqueta, array $permitidas, bool $requerido = true): ?string
    {
        $valor = $this->crudo($campo);

        if ($valor === '') {
            return $this->vacio($etiqueta, $requerido);
        }

        return in_array($valor, array_map('strval', $permitidas), true) ? $valor : $this->error("Selecciona una opción válida en {$etiqueta}.");
    }

    public function fecha(string $campo, string $etiqueta, string $desde, string $hasta, bool $requerido = true): ?string
    {
        $valor = $this->crudo($campo);

        if ($valor === '') {
            return $this->vacio($etiqueta, $requerido);
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
            return $this->error("{$etiqueta} no es una fecha válida.");
        }

        if ($valor < $desde || $valor > $hasta) {
            return $this->error("{$etiqueta} debe estar entre {$desde} y {$hasta}.");
        }

        return $valor;
    }

    public function contrasena(string $campo, string $confirmacion): ?string
    {
        $valor = $this->entrada[$campo] ?? '';
        $repetida = $this->entrada[$confirmacion] ?? '';

        if (!is_string($valor) || mb_strlen($valor) < 8 || mb_strlen($valor) > 72) {
            return $this->error('La contraseña debe tener entre 8 y 72 caracteres.');
        }

        if (!is_string($repetida) || !hash_equals($valor, $repetida)) {
            return $this->error('Las contraseñas no coinciden.');
        }

        return $valor;
    }

    public function enteros(string $campo): array
    {
        $valores = $this->entrada[$campo] ?? [];

        if (!is_array($valores)) {
            return [];
        }

        $enteros = array_filter(
            array_map(static fn (mixed $valor): int|false => filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), $valores),
            static fn (int|false $valor): bool => $valor !== false
        );

        return array_values(array_unique($enteros));
    }

    public function aceptado(string $campo, string $mensaje): bool
    {
        if (($this->entrada[$campo] ?? '') !== '1') {
            $this->error($mensaje);

            return false;
        }

        return true;
    }

    public function agregarError(string $mensaje): void
    {
        $this->errores[] = $mensaje;
    }

    public function valido(): bool
    {
        return $this->errores === [];
    }

    public function errores(): array
    {
        return $this->errores;
    }

    private function crudo(string $campo): string
    {
        $valor = $this->entrada[$campo] ?? '';

        return is_string($valor) ? trim($valor) : '';
    }

    private function vacio(string $etiqueta, bool $requerido): null
    {
        if ($requerido) {
            $this->errores[] = 'Indica ' . lcfirst($etiqueta) . '.';
        }

        return null;
    }

    private function error(string $mensaje): null
    {
        $this->errores[] = $mensaje;

        return null;
    }
}
