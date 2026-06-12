<?php

declare(strict_types=1);

namespace App\Core\Database;

/**
 * MysqlGrammar
 *
 * MySQL quotes identifiers with backticks instead of double quotes.
 * Embedded backticks are escaped by doubling.
 *
 * @package App\Core\Database
 */
class MysqlGrammar extends Grammar
{
    /**
     * @inheritDoc
     */
    protected function wrapSegment(string $segment): string
    {
        if ($segment === '*') {
            return $segment;
        }
        return '`' . str_replace('`', '``', $segment) . '`';
    }
}
