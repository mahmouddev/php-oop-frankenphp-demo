# Step 12: Building a Query Builder

## What It Does

A Query Builder is a fluent PHP API that compiles to a SQL string. Instead of writing:

```php
$rows = $conn->run(
    'SELECT id, name FROM users WHERE active = ? AND age > ? ORDER BY name LIMIT 10',
    [1, 18]
);
```

You write:

```php
$rows = QueryBuilder::table('users')
    ->select(['id', 'name'])
    ->where('active', 1)
    ->where('age', '>', 18)
    ->orderBy('name')
    ->limit(10)
    ->get();
```

These two snippets produce **identical** SQL with identical bindings. The Query Builder is just a structured way to assemble that SQL — no magic.

## How It Works

The builder is a mutable state machine. Each chainable method appends to one of four internal arrays:

```
$columns  — what to SELECT
$wheres   — WHERE clauses (with their boolean glue: AND / OR)
$bindings — the values that pair with ? placeholders
$orders   — ORDER BY entries
$limit / $offset — paging
```

`toSql()` walks that state once and produces a SQL string. `get()` calls `toSql()`, hands the string and `$bindings` to the Connection, returns the rows.

There is no eval, no string interpolation of user values, no escaping. **Values never appear in the SQL.** They sit in `$bindings` and PDO substitutes them on the database side at execute time.

## The Compilation

`toSql()` is broken into private methods, one per SQL clause:

```php
public function toSql(): string
{
    $cols = implode(', ', array_map(...$this->columns));
    $sql  = "SELECT {$cols} FROM " . $g->wrap($this->table);
    $sql .= $this->compileWheres();
    $sql .= $this->compileOrders();
    $sql .= $this->compileLimitOffset();
    return $sql;
}
```

`$g` is the Grammar. The builder asks it to wrap identifiers — it doesn't know whether to use double quotes or backticks. This is how the same builder works against SQLite, MySQL, and PostgreSQL without an `if` statement in sight.

## Where Clauses

Each call to `where()` pushes a structured entry, not a string:

```php
$this->wheres[] = [
    'type'     => 'basic',
    'column'   => $column,
    'operator' => $operator,
    'value'    => $value,
    'boolean'  => 'AND',  // or 'OR' for orWhere()
];
$this->bindings[] = $value;
```

`compileWheres()` iterates this array. The first entry starts with `WHERE`; subsequent entries are joined by their boolean (`AND` / `OR`). The value goes into `$bindings`; the SQL contains only `?`.

Specialized where types (`whereIn`, `whereNull`, `whereNotNull`) follow the same pattern: a structured entry of a different `type`, compiled by a small `match` expression in `compileWhere()`.

## Why This Matters

Three properties of this design are worth noting:

1. **Inspectable.** `toSql()` is pure. Call it without running the query and you see the exact SQL that `get()` would send. This is invaluable for debugging.

2. **Composable.** `where()` doesn't run a query — it returns `$this`. You can build a query in fragments across functions, hand it around, mutate it, and only execute when you call `get()` or `first()`.

3. **Safe by construction.** Because values go into `$bindings`, not into the SQL string, there's no path for user input to become executable SQL. SQL injection is impossible by the shape of the API, not by remembering to escape.

This is the same design Eloquent uses (`Illuminate\Database\Query\Builder`), Doctrine DBAL uses, and every major PHP ORM uses. The mechanics scale — what's here in 250 lines becomes thousands of lines in Eloquent, but the core is identical.

## INSERT / UPDATE / DELETE

These follow the same compilation pattern, just with different SQL templates:

```php
QueryBuilder::table('users')->insert(['name' => 'X', 'email' => 'x@y.z']);
QueryBuilder::table('users')->where('id', 5)->update(['active' => 0]);
QueryBuilder::table('users')->where('id', 5)->delete();
```

`insert()` returns the new id (via the Connection's `lastInsertId()`). `update()` and `delete()` return the affected row count.

## Try It

Hit `http://localhost:8080/db/builder`. The response includes:

- `compiled_sql` — what `toSql()` produced
- `bindings` — the values that go with it
- `rows` — what came back
- `query_log` — the same SQL, captured on the Connection side

Then look at `/db/raw` and compare. Same query, two ways of expressing it.

## What's Next

In the next chapter we build the Active Record `Model` class — the layer that turns rows from this builder into objects you can read and modify with `$user->name` syntax.
