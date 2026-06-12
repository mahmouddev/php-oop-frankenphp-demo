<?php

declare(strict_types=1);

namespace App\Core\Database;

/**
 * Grammar
 *
 * Handles SQL dialect differences between database drivers. The base class
 * uses ANSI-standard double-quoted identifiers (works for SQLite and
 * PostgreSQL). Driver-specific subclasses override only what differs.
 *
 * Why split this out?
 * Eloquent has the same abstraction (Illuminate\Database\Query\Grammars).
 * It's the answer to "how does one ORM support five databases?" — almost
 * everything is shared SQL, and a few methods diverge per dialect.
 *
 * @package App\Core\Database
 */
class Grammar
{
    /**
     * Wrap an identifier (table or column name) for safe inclusion in SQL.
     *
     * Supports dotted forms like "users.name" → `"users"."name"`.
     * Returns the literal `*` unchanged so SELECT * still works.
     */
    public function wrap(string $identifier): string
    {
        if ($identifier === '*') {
            return $identifier;
        }
        if (str_contains($identifier, '.')) {
            $parts = explode('.', $identifier);
            return implode('.', array_map(fn($p) => $this->wrapSegment($p), $parts));
        }
        return $this->wrapSegment($identifier);
    }

    /**
     * Wrap a single identifier segment. Override in subclasses for different
     * quote characters.
     */
    protected function wrapSegment(string $segment): string
    {
        if ($segment === '*') {
            return $segment;
        }
        // Escape embedded double-quote by doubling it (SQL standard).
        return '"' . str_replace('"', '""', $segment) . '"';
    }

    /**
     * The parameter placeholder used in prepared statements.
     * All three drivers we support use the ? form.
     */
    public function parameter(): string
    {
        return '?';
    }

    /**
     * Compile the SQL clause for "INSERT ... and return the new id".
     *
     * SQLite and MySQL rely on lastInsertId() implicitly (returns from the
     * driver). PostgreSQL needs an explicit RETURNING clause.
     */
    public function compileInsertGetIdSuffix(string $primaryKey): string
    {
        return '';
    }
}
