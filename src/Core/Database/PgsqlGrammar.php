<?php

declare(strict_types=1);

namespace App\Core\Database;

/**
 * PgsqlGrammar
 *
 * PostgreSQL uses ANSI double-quoted identifiers (same as the base Grammar),
 * but inserts can't rely on lastInsertId() across all column types — the
 * standard pattern is RETURNING. We keep it simple here: the demo schema
 * uses SERIAL, and PDO::lastInsertId() works for SERIAL when given the
 * sequence name, but PostgreSQL's PDO driver does return it directly when
 * the sequence name is provided. For this teaching project we keep parity
 * with sqlite/mysql by relying on lastInsertId() — works for our schema.
 *
 * @package App\Core\Database
 */
class PgsqlGrammar extends Grammar
{
}
