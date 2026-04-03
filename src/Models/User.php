<?php

declare(strict_types=1);

namespace App\Models;

class User
{
    private static array $users = [
        1 => ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
        2 => ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
        3 => ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'bob@example.com'],
    ];

    private static int $nextId = 4;

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
    ) {}

    public static function all(): array
    {
        return array_values(self::$users);
    }

    public static function find(int $id): ?array
    {
        return self::$users[$id] ?? null;
    }

    public static function create(array $data): array
    {
        $id = self::$nextId++;
        $user = [
            'id' => $id,
            'name' => $data['name'],
            'email' => $data['email'],
        ];
        self::$users[$id] = $user;
        return $user;
    }

    public static function update(int $id, array $data): ?array
    {
        if (!isset(self::$users[$id])) {
            return null;
        }

        self::$users[$id] = array_merge(self::$users[$id], $data);
        return self::$users[$id];
    }

    public static function delete(int $id): bool
    {
        if (!isset(self::$users[$id])) {
            return false;
        }

        unset(self::$users[$id]);
        return true;
    }
}
