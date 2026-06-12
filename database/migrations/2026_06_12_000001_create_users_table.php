<?php

declare(strict_types=1);

use App\Core\Database\Connection;

/**
 * Migration: create the users table.
 *
 * Laravel 9+ migration style: return an anonymous class with up() / down()
 * methods. The migration runner (database/migrate.php) iterates files in
 * this directory in alphabetical (timestamp) order and calls up() on each.
 *
 * We don't implement a Schema Builder here — that's a separate concern from
 * the ORM mechanics we're teaching. The migration writes plain SQL adjusted
 * per driver. A future series can replace this with a real Schema Builder.
 */
return new class {
    /**
     * Run the migration.
     */
    public function up(Connection $connection): void
    {
        $driver = $connection->getDriver();

        $autoId = match ($driver) {
            'sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'mysql'  => 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY',
            'pgsql'  => 'SERIAL PRIMARY KEY',
        };

        $boolType = match ($driver) {
            'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            'mysql'  => 'TINYINT(1) NOT NULL DEFAULT 1',
            'pgsql'  => 'BOOLEAN NOT NULL DEFAULT TRUE',
        };

        $connection->execute('DROP TABLE IF EXISTS users');
        $connection->execute("CREATE TABLE users (
            id      {$autoId},
            name    VARCHAR(100) NOT NULL,
            email   VARCHAR(150) NOT NULL UNIQUE,
            active  {$boolType}
        )");
    }

    /**
     * Reverse the migration.
     */
    public function down(Connection $connection): void
    {
        $connection->execute('DROP TABLE IF EXISTS users');
    }
};
