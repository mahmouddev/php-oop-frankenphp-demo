<?php

declare(strict_types=1);

namespace App\Core\Database;

use App\Core\Config;
use RuntimeException;

/**
 * ConnectionManager
 *
 * Resolves and caches Connection instances by name. Mirrors Laravel's
 * Illuminate\Database\DatabaseManager (in spirit, not in feature parity).
 *
 * The student switches drivers by editing DB_CONNECTION in .env.
 * Code that calls `ConnectionManager::getInstance()->connection()` with no
 * arguments always gets the "default" connection from config/database.php.
 *
 * @package App\Core\Database
 */
class ConnectionManager
{
    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Cached Connection objects, keyed by connection name.
     *
     * @var array<string, Connection>
     */
    private array $connections = [];

    /**
     * Get the manager singleton.
     */
    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * Reset the singleton. Useful for tests, not used in production.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    /**
     * Get a Connection by name. Falls back to the default from config.
     */
    public function connection(?string $name = null): Connection
    {
        $name ??= (string) Config::get('database.default', 'sqlite');

        if (!isset($this->connections[$name])) {
            $config = Config::get("database.connections.{$name}");
            if (!is_array($config)) {
                throw new RuntimeException(
                    "Database connection '{$name}' is not defined in config/database.php."
                );
            }
            $this->connections[$name] = new Connection($config);
        }

        return $this->connections[$name];
    }

    /**
     * Forget a cached connection. The next call to connection() will rebuild it.
     */
    public function forget(string $name): void
    {
        unset($this->connections[$name]);
    }
}
