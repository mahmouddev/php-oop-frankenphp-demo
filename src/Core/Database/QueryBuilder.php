<?php

declare(strict_types=1);

namespace App\Core\Database;

use InvalidArgumentException;

/**
 * QueryBuilder
 *
 * A fluent SQL builder. The pedagogical heart of Phase 1: each chainable
 * method records state (columns, wheres, orders, limit), and `toSql()`
 * compiles that state into a parameterized SQL string.
 *
 * Two things worth pointing out to the student:
 *
 *  1. `toSql()` is a pure function over the builder's state — no I/O.
 *     The student can call it without hitting the database, see the SQL,
 *     and understand exactly what `get()` will run.
 *
 *  2. Values never appear in the SQL string. They go into $bindings,
 *     and PDO substitutes them safely during prepare/execute. This is
 *     how the builder avoids SQL injection without any special escaping.
 *
 * @package App\Core\Database
 */
class QueryBuilder
{
    private Connection $connection;
    private string $table;

    /** @var array<int, string> */
    private array $columns = ['*'];

    /**
     * Each entry is one WHERE clause:
     *   - basic:  ['type' => 'basic', 'column' => ..., 'operator' => ..., 'value' => ..., 'boolean' => 'AND'|'OR']
     *   - in:     ['type' => 'in',    'column' => ..., 'values'   => [...], 'boolean' => 'AND'|'OR']
     *   - null:   ['type' => 'null',  'column' => ..., 'not' => bool, 'boolean' => 'AND'|'OR']
     *
     * @var array<int, array<string, mixed>>
     */
    private array $wheres = [];

    /**
     * Positional bindings used by PDO. Built up alongside $wheres / SET clauses.
     *
     * @var array<int, mixed>
     */
    private array $bindings = [];

    /** @var array<int, array{column: string, direction: string}> */
    private array $orders = [];

    private ?int $limit = null;
    private ?int $offset = null;

    public function __construct(string $table, ?Connection $connection = null)
    {
        $this->table      = $table;
        $this->connection = $connection ?? ConnectionManager::getInstance()->connection();
    }

    /**
     * Create a builder bound to a specific table.
     */
    public static function table(string $table, ?Connection $connection = null): self
    {
        return new self($table, $connection);
    }

    /* -------------------------------------------------------------------------
     | Building blocks
     | ----------------------------------------------------------------------- */

    /**
     * Restrict the SELECT to these columns.
     *
     * @param array<int, string>|string $columns
     */
    public function select(array|string $columns): self
    {
        $this->columns = is_array($columns) ? array_values($columns) : [$columns];
        return $this;
    }

    /**
     * Add a WHERE clause. Two forms accepted:
     *   where('id', 5)              // implies =
     *   where('age', '>', 18)
     */
    public function where(string $column, mixed $operatorOrValue, mixed $value = null): self
    {
        return $this->addWhere('AND', $column, $operatorOrValue, $value);
    }

    public function orWhere(string $column, mixed $operatorOrValue, mixed $value = null): self
    {
        return $this->addWhere('OR', $column, $operatorOrValue, $value);
    }

    private function addWhere(string $boolean, string $column, mixed $operatorOrValue, mixed $value): self
    {
        if (func_num_args() === 3) {
            // Two args after $boolean: column, value → operator defaults to '='
            $operator = '=';
            $val      = $operatorOrValue;
        } else {
            $operator = (string) $operatorOrValue;
            $val      = $value;
        }
        $this->validateOperator($operator);
        $this->wheres[]  = [
            'type'     => 'basic',
            'column'   => $column,
            'operator' => $operator,
            'value'    => $val,
            'boolean'  => $boolean,
        ];
        $this->bindings[] = $val;
        return $this;
    }

    /**
     * @param array<int, mixed> $values
     */
    public function whereIn(string $column, array $values, string $boolean = 'AND'): self
    {
        if (empty($values)) {
            // Empty IN list — force a false condition without changing the table.
            $this->wheres[]   = ['type' => 'raw', 'sql' => '0 = 1', 'boolean' => $boolean];
            return $this;
        }
        $this->wheres[] = [
            'type'    => 'in',
            'column'  => $column,
            'values'  => array_values($values),
            'boolean' => $boolean,
        ];
        foreach ($values as $v) {
            $this->bindings[] = $v;
        }
        return $this;
    }

    public function whereNull(string $column, string $boolean = 'AND'): self
    {
        $this->wheres[] = ['type' => 'null', 'column' => $column, 'not' => false, 'boolean' => $boolean];
        return $this;
    }

    public function whereNotNull(string $column, string $boolean = 'AND'): self
    {
        $this->wheres[] = ['type' => 'null', 'column' => $column, 'not' => true, 'boolean' => $boolean];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException("Order direction must be ASC or DESC, got: {$direction}");
        }
        $this->orders[] = ['column' => $column, 'direction' => $direction];
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    /* -------------------------------------------------------------------------
     | Execution
     | ----------------------------------------------------------------------- */

    /**
     * Run the SELECT and return all rows.
     *
     * @return array<int, array<string, mixed>>
     */
    public function get(): array
    {
        return $this->connection->run($this->toSql(), $this->bindings);
    }

    /**
     * Run the SELECT and return the first row (or null).
     *
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        $previousLimit = $this->limit;
        $this->limit   = 1;
        try {
            $rows = $this->get();
        } finally {
            $this->limit = $previousLimit;
        }
        return $rows[0] ?? null;
    }

    /**
     * Shortcut for `where($key, $id)->first()`.
     */
    public function find(mixed $id, string $key = 'id'): ?array
    {
        return $this->where($key, $id)->first();
    }

    /**
     * COUNT(*) over the current where clauses (orders/limit/offset ignored).
     */
    public function count(): int
    {
        $originalColumns = $this->columns;
        $originalLimit   = $this->limit;
        $originalOffset  = $this->offset;
        $originalOrders  = $this->orders;

        $this->columns = ['COUNT(*) AS aggregate'];
        $this->limit   = null;
        $this->offset  = null;
        $this->orders  = [];

        try {
            $rows = $this->get();
        } finally {
            $this->columns = $originalColumns;
            $this->limit   = $originalLimit;
            $this->offset  = $originalOffset;
            $this->orders  = $originalOrders;
        }

        return (int) ($rows[0]['aggregate'] ?? 0);
    }

    /**
     * INSERT a single row. Returns the new id as a string.
     *
     * @param array<string, mixed> $data
     */
    public function insert(array $data): string
    {
        if (empty($data)) {
            throw new InvalidArgumentException('insert() requires at least one column.');
        }
        $g            = $this->connection->getGrammar();
        $cols         = implode(', ', array_map(fn($c) => $g->wrap($c), array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), $g->parameter()));
        $sql          = "INSERT INTO " . $g->wrap($this->table) . " ({$cols}) VALUES ({$placeholders})";
        return $this->connection->insertGetId($sql, array_values($data));
    }

    /**
     * UPDATE rows matching the current WHERE clauses. Returns affected rows.
     *
     * @param array<string, mixed> $data
     */
    public function update(array $data): int
    {
        if (empty($data)) {
            throw new InvalidArgumentException('update() requires at least one column.');
        }
        $g    = $this->connection->getGrammar();
        $sets = implode(', ', array_map(
            fn($c) => $g->wrap($c) . ' = ' . $g->parameter(),
            array_keys($data)
        ));
        $sql  = "UPDATE " . $g->wrap($this->table) . " SET {$sets}" . $this->compileWheres();
        $bindings = array_merge(array_values($data), $this->bindings);
        return $this->connection->execute($sql, $bindings);
    }

    /**
     * DELETE rows matching the current WHERE clauses. Returns affected rows.
     */
    public function delete(): int
    {
        $g   = $this->connection->getGrammar();
        $sql = "DELETE FROM " . $g->wrap($this->table) . $this->compileWheres();
        return $this->connection->execute($sql, $this->bindings);
    }

    /* -------------------------------------------------------------------------
     | Compilation
     | ----------------------------------------------------------------------- */

    /**
     * Compile the current builder state into a SELECT SQL string.
     *
     * This is the teaching showcase. Print this in a route handler and
     * the student sees the builder's state become real SQL.
     */
    public function toSql(): string
    {
        $g    = $this->connection->getGrammar();
        $cols = implode(', ', array_map(fn($c) => $this->wrapColumn($c, $g), $this->columns));

        $sql = "SELECT {$cols} FROM " . $g->wrap($this->table);
        $sql .= $this->compileWheres();
        $sql .= $this->compileOrders();
        $sql .= $this->compileLimitOffset();
        return $sql;
    }

    /**
     * Return the bindings that pair with toSql().
     *
     * @return array<int, mixed>
     */
    public function getBindings(): array
    {
        return $this->bindings;
    }

    /**
     * Wrap a SELECT column expression. Leaves anything containing parentheses
     * or whitespace untouched (e.g. "COUNT(*) AS aggregate").
     */
    private function wrapColumn(string $column, Grammar $g): string
    {
        if (preg_match('/[\s(]/', $column)) {
            return $column;
        }
        return $g->wrap($column);
    }

    private function compileWheres(): string
    {
        if (empty($this->wheres)) {
            return '';
        }
        $g     = $this->connection->getGrammar();
        $parts = [];
        foreach ($this->wheres as $i => $w) {
            $prefix = $i === 0 ? '' : " {$w['boolean']} ";
            $parts[] = $prefix . $this->compileWhere($w, $g);
        }
        return ' WHERE ' . implode('', $parts);
    }

    private function compileWhere(array $w, Grammar $g): string
    {
        return match ($w['type']) {
            'basic' => $g->wrap($w['column']) . " {$w['operator']} " . $g->parameter(),
            'in'    => $g->wrap($w['column']) . ' IN (' .
                       implode(', ', array_fill(0, count($w['values']), $g->parameter())) . ')',
            'null'  => $g->wrap($w['column']) . ' IS ' . ($w['not'] ? 'NOT ' : '') . 'NULL',
            'raw'   => (string) $w['sql'],
            default => throw new InvalidArgumentException("Unknown where type: {$w['type']}"),
        };
    }

    private function compileOrders(): string
    {
        if (empty($this->orders)) {
            return '';
        }
        $g      = $this->connection->getGrammar();
        $parts  = array_map(
            fn($o) => $g->wrap($o['column']) . ' ' . $o['direction'],
            $this->orders
        );
        return ' ORDER BY ' . implode(', ', $parts);
    }

    private function compileLimitOffset(): string
    {
        $sql = '';
        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }
        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }
        return $sql;
    }

    private function validateOperator(string $operator): void
    {
        $allowed = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN'];
        if (!in_array(strtoupper($operator), $allowed, true)) {
            throw new InvalidArgumentException("Unsupported operator: {$operator}");
        }
    }
}
