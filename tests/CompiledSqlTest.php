<?php

declare(strict_types=1);

namespace Kinetis\QueryBuilder\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Every case in CompiledSqlCases compiles and sends exactly the SQL and
 * parameters it did when the fixture was recorded, through toSelectSql(),
 * first(), get(), count() and exists(), and a builder used by those
 * terminals compiles the same select afterwards.
 */
final class CompiledSqlTest extends TestCase
{
    public function test_every_builder_compiles_and_sends_the_recorded_sql(): void
    {
        self::assertSame(require __DIR__ . '/Fixtures/compiled-sql.php', CompiledSqlCases::outcomes());
    }

    public function test_a_builder_compiles_the_same_select_after_its_terminals_ran(): void
    {
        foreach (CompiledSqlCases::outcomes() as $name => $outcome) {
            self::assertSame($outcome['select'], $outcome['after'], $name);
        }
    }
}
