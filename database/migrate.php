<?php

declare(strict_types=1);

/**
 * database/migrate.php
 *
 * Migration runner. Iterates all files in database/migrations/ in
 * alphabetical order (which means timestamp order, given Laravel's naming
 * convention) and calls `up()` on each.
 *
 * Run from inside the container:
 *   docker compose exec app php database/migrate.php
 *
 * Use the `--down` flag to roll back instead:
 *   docker compose exec app php database/migrate.php --down
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\ConnectionManager;

$connection = ConnectionManager::getInstance()->connection();
$driver     = $connection->getDriver();
$direction  = in_array('--down', $argv, true) ? 'down' : 'up';

echo "Migrating ({$direction}) on driver: {$driver}\n";

$files = glob(__DIR__ . '/migrations/*.php') ?: [];
sort($files);

if ($direction === 'down') {
    $files = array_reverse($files);
}

foreach ($files as $file) {
    $migration = require $file;
    $name      = basename($file, '.php');
    echo "  {$direction}: {$name}\n";
    $migration->{$direction}($connection);
}

echo "Done. " . count($files) . " migration(s) applied.\n";
