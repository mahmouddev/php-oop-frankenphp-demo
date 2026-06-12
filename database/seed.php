<?php

declare(strict_types=1);

/**
 * database/seed.php
 *
 * Seed runner. Instantiates every seeder class in database/seeders/ (by
 * convention, classes implementing `run(Connection $connection): void`)
 * and calls `run()` on each.
 *
 * Run from inside the container:
 *   docker compose exec app php database/seed.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database\ConnectionManager;
use Database\Seeders\UsersSeeder;

$connection = ConnectionManager::getInstance()->connection();
$driver     = $connection->getDriver();

echo "Seeding on driver: {$driver}\n";

$seeders = [
    UsersSeeder::class,
];

foreach ($seeders as $seederClass) {
    echo "  running: {$seederClass}\n";
    (new $seederClass())->run($connection);
}

echo "All seeders complete.\n";
