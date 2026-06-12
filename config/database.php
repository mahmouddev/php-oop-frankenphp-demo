<?php

declare(strict_types=1);

use App\Core\Config;

/**
 * Database configuration.
 *
 * The 'default' key picks which connection is used when none is specified.
 * Each entry under 'connections' is a self-contained config that the
 * Connection class translates into a PDO instance.
 *
 * Switch the active driver by setting DB_CONNECTION in your .env file.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Default connection
    |--------------------------------------------------------------------------
    */
    'default' => Config::env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Connections
    |--------------------------------------------------------------------------
    | Each connection lists the driver and its required parameters. Three
    | drivers are supported out of the box: sqlite, mysql, pgsql. Adding a
    | new driver requires (a) a new entry here, (b) a Grammar subclass, and
    | (c) the matching PDO extension installed in the container.
    */
    'connections' => [

        'sqlite' => [
            'driver'   => 'sqlite',
            'database' => Config::env('DB_DATABASE', dirname(__DIR__) . '/database/app.sqlite'),
        ],

        'mysql' => [
            'driver'   => 'mysql',
            'host'     => Config::env('DB_HOST', '127.0.0.1'),
            'port'     => (int) Config::env('DB_PORT', 3306),
            'database' => Config::env('DB_DATABASE', 'app'),
            'username' => Config::env('DB_USERNAME', 'root'),
            'password' => Config::env('DB_PASSWORD', ''),
            'charset'  => Config::env('DB_CHARSET', 'utf8mb4'),
        ],

        'pgsql' => [
            'driver'   => 'pgsql',
            'host'     => Config::env('DB_HOST', '127.0.0.1'),
            'port'     => (int) Config::env('DB_PORT', 5432),
            'database' => Config::env('DB_DATABASE', 'app'),
            'username' => Config::env('DB_USERNAME', 'postgres'),
            'password' => Config::env('DB_PASSWORD', ''),
        ],

    ],

];
