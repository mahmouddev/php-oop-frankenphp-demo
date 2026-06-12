<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Config
 *
 * Tiny configuration and environment loader. Mirrors (in spirit) the helpers
 * Laravel exposes as `env()` and `config()`. Reads `.env` once into a static
 * cache, and lazily loads files under `config/` on demand.
 *
 * Usage:
 * ```php
 * Config::env('DB_CONNECTION', 'sqlite');
 * Config::get('database.default');
 * Config::get('database.connections.mysql.host', '127.0.0.1');
 * ```
 *
 * @package App\Core
 */
class Config
{
    /**
     * Parsed environment values from .env (null until first load).
     *
     * @var array<string, string>|null
     */
    private static ?array $env = null;

    /**
     * Cache of loaded config files, keyed by file basename (without .php).
     *
     * @var array<string, mixed>
     */
    private static array $configCache = [];

    /**
     * Project root (directory containing config/ and .env). Lazily resolved.
     *
     * @var string|null
     */
    private static ?string $projectRoot = null;

    /**
     * Determine the project root by walking up from this file.
     */
    private static function projectRoot(): string
    {
        // src/Core/Config.php → ../../ is the project root
        return self::$projectRoot ??= dirname(__DIR__, 2);
    }

    /**
     * Load the .env file into memory if it exists. Idempotent.
     */
    public static function loadEnv(?string $path = null): void
    {
        if (self::$env !== null) {
            return;
        }
        $path ??= self::projectRoot() . '/.env';
        self::$env = [];

        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            // Strip surrounding quotes if present
            if (strlen($value) >= 2 && (
                ($value[0] === '"' && $value[-1] === '"') ||
                ($value[0] === "'" && $value[-1] === "'")
            )) {
                $value = substr($value, 1, -1);
            }
            self::$env[$key] = $value;
        }
    }

    /**
     * Get an environment variable. Checks (in order): .env file, $_ENV, getenv().
     *
     * Recognizes the literal strings "true", "false", and "null" as their
     * typed equivalents.
     */
    public static function env(string $key, mixed $default = null): mixed
    {
        self::loadEnv();

        $raw = self::$env[$key] ?? ($_ENV[$key] ?? null);
        if ($raw === null) {
            $get = getenv($key);
            $raw = $get === false ? null : $get;
        }
        if ($raw === null) {
            return $default;
        }

        return match (strtolower((string) $raw)) {
            'true'  => true,
            'false' => false,
            'null'  => null,
            ''      => $default,
            default => $raw,
        };
    }

    /**
     * Get a config value using dot notation: 'file.key.subkey'.
     *
     * The first segment is the config file name under `config/`. Subsequent
     * segments traverse the returned array.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (!array_key_exists($file, self::$configCache)) {
            $configPath = self::projectRoot() . "/config/{$file}.php";
            if (!is_file($configPath)) {
                self::$configCache[$file] = null;
            } else {
                self::$configCache[$file] = require $configPath;
            }
        }

        $value = self::$configCache[$file];
        if ($value === null) {
            return $default;
        }
        if (empty($segments)) {
            return $value;
        }

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    /**
     * Reset internal caches. Useful for testing.
     */
    public static function reset(): void
    {
        self::$env = null;
        self::$configCache = [];
        self::$projectRoot = null;
    }
}
