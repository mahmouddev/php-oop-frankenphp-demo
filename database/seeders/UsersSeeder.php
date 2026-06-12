<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database\Connection;
use App\Core\Database\QueryBuilder;

/**
 * UsersSeeder
 *
 * Inserts demo users using the QueryBuilder (not raw SQL) so the seeder
 * doubles as a usage example. Idempotent: clears the table first.
 *
 * Run by database/seed.php.
 */
class UsersSeeder
{
    public function run(Connection $connection): void
    {
        // Clear existing rows so the seeder is re-runnable.
        $connection->execute('DELETE FROM users');

        $users = [
            ['name' => 'John Doe',    'email' => 'john@example.com',  'active' => 1],
            ['name' => 'Jane Smith',  'email' => 'jane@example.com',  'active' => 1],
            ['name' => 'Bob Johnson', 'email' => 'bob@example.com',   'active' => 0],
            ['name' => 'Alice Brown', 'email' => 'alice@example.com', 'active' => 1],
            ['name' => 'Mark Twain',  'email' => 'mark@example.com',  'active' => 1],
        ];

        foreach ($users as $user) {
            $id = QueryBuilder::table('users', $connection)->insert($user);
            echo "  inserted: id={$id} {$user['name']}\n";
        }

        echo "Done. " . count($users) . " users seeded.\n";
    }
}
