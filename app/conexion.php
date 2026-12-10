<?php

declare(strict_types=1);

namespace NexoTalento\Datos;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Conexion
{
    private const SERVIDOR = 'localhost';
    private const PUERTO = 5432;
    private const BASE_DATOS = '';
    private const USUARIO = '';
    private const CONTRASENA = '';
    private const CHARSET = 'utf8mb4';

    private static ?self $instancia = null;

    private PDO $pdo;

    private function __construct()
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=require',
            getenv('NEXO_DB_HOST') ?: self::SERVIDOR,
            (int) (getenv('NEXO_DB_PUERTO') ?: self::PUERTO),
            getenv('NEXO_DB_NOMBRE') ?: self::BASE_DATOS
        );

        $this->pdo = new PDO(
            $dsn,
            getenv('NEXO_DB_USUARIO') ?: self::USUARIO,
            getenv('NEXO_DB_CONTRASENA') ?: self::CONTRASENA,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]
        );
    }

    public static function obtener(): self
    {
        return self::$instancia ??= new self();
    }

    public function consultar(string $sql, array $parametros = []): array
    {
        return $this->preparar($sql, $parametros)->fetchAll();
    }

    public function consultarFila(string $sql, array $parametros = []): ?array
    {
        $fila = $this->preparar($sql, $parametros)->fetch();

        return $fila === false ? null : $fila;
    }

    public function consultarValor(string $sql, array $parametros = []): mixed
    {
        $valor = $this->preparar($sql, $parametros)->fetchColumn();

        return $valor === false ? null : $valor;
    }

    public function ejecutar(string $sql, array $parametros = []): int
    {
        return $this->preparar($sql, $parametros)->rowCount();
    }

    public function ultimoId(): int
    {
        return (int) $this->pdo->query('SELECT lastval()')->fetchColumn();
    }

    public function transaccion(callable $operacion): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $resultado = $operacion($this);
            $this->pdo->commit();

            return $resultado;
        } catch (Throwable $error) {
            $this->pdo->rollBack();

            throw $error;
        }
    }

    public static function marcadores(string $prefijo, array $valores): array
    {
        $parametros = [];

        foreach (array_values($valores) as $indice => $valor) {
            $parametros[$prefijo . $indice] = $valor;
        }

        return [implode(', ', array_map(static fn (string $nombre): string => ':' . $nombre, array_keys($parametros))), $parametros];
    }

    public static function esReglaNegocio(PDOException $error): bool
    {
        return in_array($error->errorInfo[0] ?? '', ['45000', 'P0001'], true);
    }

    public static function esDuplicado(PDOException $error): bool
    {
        return ($error->errorInfo[0] ?? '') === '23505';
    }

    public static function mensajeError(PDOException $error): string
    {
        $linea = strtok((string) ($error->errorInfo[2] ?? ''), "\n");

        return $linea === false || $linea === ''
            ? 'La base de datos rechazó la operación.'
            : (string) preg_replace('/^ERROR:\s*/', '', $linea);
    }

    private function preparar(string $sql, array $parametros): PDOStatement
    {
        $sentencia = $this->pdo->prepare($sql);

        foreach ($parametros as $nombre => $valor) {
            $valor = is_bool($valor) ? (int) $valor : $valor;
            $sentencia->bindValue(is_int($nombre) ? $nombre + 1 : ':' . ltrim($nombre, ':'), $valor, match (true) {
                is_int($valor) => PDO::PARAM_INT,
                is_bool($valor) => PDO::PARAM_BOOL,
                $valor === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }

        $sentencia->execute();

        return $sentencia;
    }

    private function __clone()
    {
    }
}
