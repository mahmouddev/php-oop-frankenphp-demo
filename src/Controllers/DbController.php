<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database\ConnectionManager;
use App\Core\Database\QueryBuilder;

/**
 * DbController
 *
 * Teaching endpoints for the ORM series (Phase 1).
 * Each endpoint surfaces the SQL that was actually executed so the student
 * can see the connection between PHP code and the wire protocol.
 *
 * Routes:
 *   GET /db/raw       — raw SQL via Connection::run()
 *   GET /db/builder   — same query via the QueryBuilder
 *
 * @package App\Controllers
 */
class DbController extends Controller
{
    /**
     * Raw SQL demo. Shows that PDO (wrapped in our Connection class) is the
     * foundation everything else sits on.
     */
    public function raw(Request $request): Response
    {
        $connection = ConnectionManager::getInstance()->connection();
        $connection->flushQueryLog();

        $sql      = 'SELECT id, name, email, active FROM users WHERE active = ? ORDER BY name';
        $bindings = [1];
        $rows     = $connection->run($sql, $bindings);

        return $this->json([
            'demo'      => 'raw SQL via Connection::run()',
            'driver'    => $connection->getDriver(),
            'sql'       => $sql,
            'bindings'  => $bindings,
            'row_count' => count($rows),
            'rows'      => $rows,
            'query_log' => $connection->getQueryLog(),
        ]);
    }

    /**
     * QueryBuilder demo. Shows the SAME result built via the fluent API.
     * The response includes the compiled SQL so the student can compare.
     */
    public function builder(Request $request): Response
    {
        $connection = ConnectionManager::getInstance()->connection();
        $connection->flushQueryLog();

        $builder = QueryBuilder::table('users', $connection)
            ->select(['id', 'name', 'email', 'active'])
            ->where('active', 1)
            ->orderBy('name');

        $sql      = $builder->toSql();
        $bindings = $builder->getBindings();
        $rows     = $builder->get();
        $total    = QueryBuilder::table('users', $connection)->count();

        return $this->json([
            'demo'         => 'QueryBuilder fluent API',
            'driver'       => $connection->getDriver(),
            'compiled_sql' => $sql,
            'bindings'     => $bindings,
            'row_count'    => count($rows),
            'total_users'  => $total,
            'rows'         => $rows,
            'query_log'    => $connection->getQueryLog(),
        ]);
    }
}
