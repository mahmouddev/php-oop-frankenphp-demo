# Step 11: Database Connection (PDO is the Foundation)

## The Premise

Before we build a Query Builder, before we build an Active Record Model, we need to answer one question: **what actually talks to the database?**

The answer is PDO (PHP Data Objects). PDO is a thin, driver-agnostic database layer that ships with PHP. Eloquent, Doctrine, every PHP ORM you've used — all of them eventually call PDO. If you understand PDO, you understand the floor everything else stands on.

## What We Built

```
src/Core/Database/
├── Connection.php           PDO wrapper with query logging
├── ConnectionManager.php    Resolves connections by name (singleton)
├── Grammar.php              Base SQL dialect helper
├── SqliteGrammar.php
├── MysqlGrammar.php
└── PgsqlGrammar.php
config/database.php          Driver definitions
.env.example                 Driver selection
```

## The Configurable Driver

`config/database.php` defines named connections, the same shape Laravel uses:

```php
return [
    'default' => Config::env('DB_CONNECTION', 'sqlite'),
    'connections' => [
        'sqlite' => ['driver' => 'sqlite', 'database' => ...],
        'mysql'  => ['driver' => 'mysql',  'host' => ..., 'username' => ...],
        'pgsql'  => ['driver' => 'pgsql',  'host' => ..., 'username' => ...],
    ],
];
```

Switching driver is a one-line change in `.env`:

```
DB_CONNECTION=sqlite
# DB_CONNECTION=mysql
```

No code change. That's the entire point of the configuration layer.

## The Connection Class

`Connection` does three things:

1. Takes a config array, builds a `PDO` instance with sensible defaults (exceptions on errors, associative-array fetch mode, no emulated prepares).
2. Exposes three methods: `run()` for SELECT, `execute()` for write statements, `insertGetId()` for INSERTs that return an id.
3. Records every query in a log so demo routes can show the student what was sent over the wire.

```php
$conn = ConnectionManager::getInstance()->connection();
$rows = $conn->run('SELECT * FROM users WHERE active = ?', [1]);
```

`PDO::ATTR_EMULATE_PREPARES = false` matters. With emulation on, PDO inlines bindings client-side before sending to the server. With it off (the default we set), the server prepares the statement and the bindings travel as separate values — that's how prepared statements protect against SQL injection.

## The Grammar Layer

Most SQL is the same across drivers. A few things aren't:

- MySQL quotes identifiers with backticks: `` `users`.`name` ``
- PostgreSQL and SQLite use ANSI double quotes: `"users"."name"`
- Some constructs (RETURNING, LIMIT placement, BOOLEAN literals) vary

We isolate these differences in `Grammar`. The base class implements ANSI quoting; `MysqlGrammar` overrides one method to use backticks. The Query Builder asks the grammar how to quote identifiers and never has to think about which driver it's talking to.

This is exactly the same split Eloquent uses (`Illuminate\Database\Query\Grammars`). The idea: keep the dialect-specific stuff in a thin layer, and the bulk of your code stays driver-agnostic.

## The ConnectionManager

A singleton that caches `Connection` instances by name. The first call to `connection()` builds the PDO; subsequent calls return the cached instance. This matters because PDO connections are expensive to open — you don't want to do it per query.

```php
ConnectionManager::getInstance()->connection();          // default
ConnectionManager::getInstance()->connection('mysql');   // specific
```

In Laravel, the equivalent class is `Illuminate\Database\DatabaseManager`. Same pattern, more features.

## Try It

Run the migration and seed:

```bash
docker compose exec app php database/migrate.php
docker compose exec app php database/seed.php
```

Then hit `http://localhost:8080/db/raw`. You'll get JSON back that includes the SQL string, the bindings, and the rows — the raw materials of every database interaction in PHP.

## Key Concepts in This Chapter

| Concept | What It Means |
|---------|---------------|
| PDO | PHP's built-in driver-agnostic database layer |
| Prepared statements | SQL with `?` placeholders; bindings passed separately |
| Driver | sqlite/mysql/pgsql — which database to talk to |
| Grammar | A class encapsulating dialect-specific SQL syntax |
| Connection pooling (manager) | Cache and reuse the PDO instance across requests |

## What's Next

In the next chapter we build the Query Builder — the fluent API (`where()->orderBy()->get()`) that compiles to the SQL strings you saw here.
