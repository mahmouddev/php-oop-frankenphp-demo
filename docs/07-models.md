# Step 7: Models

## What Is a Model?

A model is the **M** in MVC. It represents and manages **data**. In a real application, models typically interact with a database. In this project, we use an in-memory array to keep things simple and focused on the architecture.

## The User Model

```php
class User
{
    private static array $users = [
        ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
        ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
        ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'bob@example.com'],
    ];

    private static int $nextId = 4;
}
```

The data is stored in a static array. `$nextId` tracks the next auto-increment ID.

## CRUD Operations

### Read All

```php
public static function all(): array
{
    return self::$users;
}
```

### Read One

```php
public static function find(int $id): ?array
{
    foreach (self::$users as $user) {
        if ($user['id'] === $id) {
            return $user;
        }
    }
    return null;
}
```

Returns `null` if the user doesn't exist — the controller then decides to return a 404.

### Create

```php
public static function create(array $data): array
{
    $user = [
        'id' => self::$nextId++,
        'name' => $data['name'],
        'email' => $data['email'],
    ];
    self::$users[] = $user;
    return $user;
}
```

### Update

```php
public static function update(int $id, array $data): ?array
{
    foreach (self::$users as &$user) {
        if ($user['id'] === $id) {
            $user = array_merge($user, $data);
            return $user;
        }
    }
    return null;
}
```

Note the `&$user` — this is a **reference**, so modifications inside the loop affect the original array.

### Delete

```php
public static function delete(int $id): bool
{
    foreach (self::$users as $key => $user) {
        if ($user['id'] === $id) {
            unset(self::$users[$key]);
            return true;
        }
    }
    return false;
}
```

## Why Static Methods?

This model uses static methods (`User::all()`, `User::find()`) because:

- There's no database connection to manage
- The data lives in a static array (shared across all calls)
- It keeps the example simple

In a production app, you'd typically use **instance methods** and a database connection (PDO, Doctrine, etc.).

## Important Limitation

Since the data is stored in memory, **it resets on every request** (unless FrankenPHP worker mode keeps the process alive). This is intentional — the focus is on understanding the MVC pattern, not on persistence.

## Next Step

[Step 8: Views & Templates](08-views.md)
