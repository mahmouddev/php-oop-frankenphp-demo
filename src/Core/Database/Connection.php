<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Connection
 *
 * Thin wrapper around PDO. Two responsibilities:
 *   1. Build a PDO instance from a driver config array.
 *   2. Expose `run`/`execute`/`insertGetId` helpers that log every query.
 *
 * The query log is the teaching feature. The demo routes display it so
 * the student can see exactly what SQL was sent and with which bindings.
 *
 * @package App\Core\Database
 */
class Connection
{
    /**
     * Underlying PDO connection.
     */
    private PDO $pdo;

    /**
     * Driver identifier (sqlite, mysql, pgsql).
     */
    private string $driver;

    /**
     * Dialect-specific grammar.
     */
    private Grammar $grammar;

    /**
     * Captured queries: [['sql' => ..., 'bindings' => [...], 'time_ms' => ...], ...]
     *
     * @var array<int, array{sql: string, bindings: array, time_ms: float}>
     */
    private array $queryLog = [];

    /**
     * Whether query logging is enabled. On by default for the teaching demo.
     */
    private bool $loggingEnabled = true;

    /**
     * @param array<string, mixed> $config Connection config from config/database.php
     */
    public function __construct(array $config)
    {
        if (!isset($config['driver'])) {
            throw new RuntimeException('Connection config requires a "driver" key.');
        }
        $this->driver = (string) $config['driver'];

        // Ensure parent directory exists for sqlite file.
        if ($this->driver === 'sqlite' && isset($config['database']) && $config['database'] !== ':memory:') {
            $dir = dirname((string) $config['database']);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }

        $this->pdo = $this->buildPdo($config);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        $this->grammar = $this->buildGrammar($this->driver);
    }

    /**
     * Build a PDO instance from the driver-specific config.
     */
    private function buildPdo(array $config): PDO
    {
        return match ($config['driver']) {
            'sqlite' => new PDO('sqlite:' . $config['database']),

            'mysql' => new PDO(
                sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $config['host'],
                    (int) $config['port'],
                    $config['database'],
                    $config['charset'] ?? 'utf8mb4'
                ),
                (string) $config['username'],
                (string) $config['password']
            ),

            'pgsql' => new PDO(
                sprintf(
                    'pgsql:host=%s;port=%d;dbname=%s',
                    $config['host'],
                    (int) $config['port'],
                    $config['database']
                ),
                (string) $config['username'],
                (string) $config['password']
            ),

            default => throw new RuntimeException("Unsupported driver: {$config['driver']}"),
        };
    }

    /**
     * Build the dialect-specific Grammar for this driver.
     */
    private function buildGrammar(string $driver): Grammar
    {
        return match ($driver) {
            'sqlite' => new SqliteGrammar(),
            'mysql'  => new MysqlGrammar(),
            'pgsql'  => new PgsqlGrammar(),
            default  => new Grammar(),
        };
    }

    /**
     * Run a SELECT query and return all rows as associative arrays.
     *
     * @param array<int, mixed> $bindings
     * @return array<int, array<string, mixed>>
     */
    public function run(string $sql, array $bindings = []): array
    {
        $stmt = $this->prepareAndExecute($sql, $bindings);
        $rows = $stmt->fetchAll();
        return $rows === false ? [] : $rows;
    }

    /**
     * Run an INSERT/UPDATE/DELETE statement and return the affected row count.
     *
     * @param array<int, mixed> $bindings
     */
    public function execute(string $sql, array $bindings = []): int
    {
        $stmt = $this->prepareAndExecute($sql, $bindings);
        return $stmt->rowCount();
    }

    /**
     * Run an INSERT statement and return the last inserted id as a string.
     *
     * @param array<int, mixed> $bindings
     */
    public function insertGetId(string $sql, array $bindings = []): string
    {
        $this->prepareAndExecute($sql, $bindings);
        return (string) $this->pdo->lastInsertId();
    }

    /**
     * Internal: prepare the statement, execute it, and record it in the log.
     *
     * @param array<int, mixed> $bindings
     */
    private function prepareAndExecute(string $sql, array $bindings): PDOStatement
    {
        $start = microtime(true);
        $stmt  = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        if ($this->loggingEnabled) {
            $this->queryLog[] = [
                'sql'      => $sql,
                'bindings' => $bindings,
                'time_ms'  => round((microtime(true) - $start) * 1000, 3),
            ];
        }
        return $stmt;
    }

    /**
     * The dialect-specific grammar.
     */
    public function getGrammar(): Grammar
    {
        return $this->grammar;
    }

    /**
     * The driver identifier (sqlite/mysql/pgsql).
     */
    public function getDriver(): string
    {
        return $this->driver;
    }

    /**
     * All queries executed since the last flush.
     *
     * @return array<int, array{sql: string, bindings: array, time_ms: float}>
     */
    public function getQueryLog(): array
    {
        return $this->queryLog;
    }

    /**
     * Clear the captured query log.
     */
    public function flushQueryLog(): void
    {
        $this->queryLog = [];
    }

    /**
     * Enable/disable query logging.
     */
    public function setLogging(bool $enabled): void
    {
        $this->loggingEnabled = $enabled;
    }

    /**
     * Direct access to the underlying PDO instance for advanced cases.
     */
    public function pdo(): PDO
    {
        return $this->pdo;
    }
}
