<?php

declare(strict_types=1);

namespace Kinetis\QueryBuilder\Tests;

use Kinetis\Persistence\Driver\BufferedSqlResult;
use Kinetis\QueryBuilder\Dialect\MySqlDialect;
use Kinetis\QueryBuilder\Exception\InvalidPaginationException;
use Kinetis\QueryBuilder\Exception\QueryBuilderException;
use Kinetis\QueryBuilder\Query;
use Kinetis\QueryBuilder\Tests\Fixtures\FakeMysqlLink;
use Kinetis\QueryBuilder\Tests\Fixtures\FakePostgresLink;
use Kinetis\QueryBuilder\Tests\Fixtures\PortableTransactionCallback;
use Kinetis\QueryBuilder\Tests\Fixtures\PreparingSpyMysqlLink;
use Kinetis\QueryBuilder\Tests\Fixtures\QueuedRowsMysqlLink;
use Kinetis\QueryBuilder\Tests\Fixtures\QueuedSqlResult;
use Kinetis\QueryBuilder\Tests\Fixtures\SpyMysqlLink;
use Kinetis\QueryBuilder\Tests\Fixtures\SpyMysqlTransaction;
use Kinetis\QueryBuilder\Tests\Fixtures\SpyPostgresLink;
use Kinetis\QueryBuilder\Tests\Fixtures\SpyPostgresTransaction;
use Kinetis\QueryBuilder\Tests\Fixtures\UnmarkedSqlTransaction;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class QueryTest extends TestCase
{
    private function mysql(): Query
    {
        return new Query(new FakeMysqlLink());
    }

    private function postgres(): Query
    {
        return new Query(new FakePostgresLink());
    }

    public function test_dialect_is_auto_detected_from_the_concrete_link(): void
    {
        self::assertSame('SELECT * FROM `users`', $this->mysql()->table('users')->toSelectSql()->sql);
        self::assertSame('SELECT * FROM "users"', $this->postgres()->table('users')->toSelectSql()->sql);
    }

    public function test_a_transaction_passed_as_the_shared_contract_keeps_its_dialect_marker(): void
    {
        $mysql = new SpyMysqlTransaction();
        $postgres = new SpyPostgresTransaction();

        PortableTransactionCallback::query($mysql)->table('users')->get();
        PortableTransactionCallback::query($postgres)->table('users')->get();

        self::assertSame('SELECT * FROM `users`', $mysql->calls[0]->sql);
        self::assertSame('SELECT * FROM "users"', $postgres->calls[0]->sql);
    }

    public function test_a_transaction_without_a_dialect_marker_is_refused_at_construction(): void
    {
        $this->expectException(QueryBuilderException::class);
        $this->expectExceptionMessage(
            'new Query() was given ' . UnmarkedSqlTransaction::class . ', a SqlTransaction carrying neither the '
            . 'MysqlLink nor the PostgresLink marker, so it names no SQL dialect to compile for.',
        );

        PortableTransactionCallback::query(new UnmarkedSqlTransaction());
    }

    /**
     * first() runs with a limit of one and leaves the caller's own limit,
     * and so the caller's SQL, as it was, including when compiling throws.
     */
    public function test_first_leaves_the_builders_limit_as_it_was(): void
    {
        $link = new SpyMysqlLink();
        $query = new Query($link)->table('users')->where('id', '>', 1)->limit(5);

        $query->first();

        self::assertSame('SELECT * FROM `users` WHERE `id` > 1 LIMIT 1', $link->calls[0]->sql);
        self::assertSame('SELECT * FROM `users` WHERE `id` > ? LIMIT 5', $query->toSelectSql()->sql);

        $locked = new Query(new SpyMysqlTransaction())->table('users')->distinct()->limit(5)->lockForUpdate();

        try {
            $locked->first();
            self::fail('A lock combined with distinct() must be refused.');
        } catch (QueryBuilderException) {
            // expected
        }

        self::assertSame(5, new \ReflectionProperty(Query::class, 'limitValue')->getValue($locked));
    }

    public function test_select_with_specific_columns_quotes_each_one(): void
    {
        $compiled = $this->mysql()->table('users')->select('id', 'email')->toSelectSql();

        self::assertSame('SELECT `id`, `email` FROM `users`', $compiled->sql);
    }

    public function test_a_single_where_binds_its_value(): void
    {
        $compiled = $this->mysql()->table('users')->where('id', '=', 42)->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `id` = ?', $compiled->sql);
        self::assertSame([42], $compiled->params);
    }

    public function test_multiple_wheres_join_with_and_by_default(): void
    {
        $compiled = $this->mysql()->table('users')
            ->where('active', '=', true)
            ->where('age', '>', 18)
            ->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `active` = ? AND `age` > ?', $compiled->sql);
        self::assertSame([true, 18], $compiled->params);
    }

    public function test_or_where_joins_with_or(): void
    {
        $compiled = $this->mysql()->table('users')
            ->where('role', '=', 'admin')
            ->orWhere('role', '=', 'owner')
            ->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `role` = ? OR `role` = ?', $compiled->sql);
        self::assertSame(['admin', 'owner'], $compiled->params);
    }

    public function test_where_in_expands_to_one_placeholder_per_value(): void
    {
        $compiled = $this->mysql()->table('users')->whereIn('id', [1, 2, 3])->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `id` IN (?, ?, ?)', $compiled->sql);
        self::assertSame([1, 2, 3], $compiled->params);
    }

    public function test_a_null_equals_predicate_compiles_to_is_null_with_no_binding(): void
    {
        $compiled = $this->mysql()->table('users')->where('deleted_at', '=', null)->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `deleted_at` IS NULL', $compiled->sql);
        self::assertSame([], $compiled->params);
    }

    /**
     * @param '!='|'<>' $operator
     */
    #[DataProvider('inequalityOperators')]
    public function test_a_null_inequality_predicate_compiles_to_is_not_null(string $operator): void
    {
        $compiled = $this->postgres()->table('users')->where('deleted_at', $operator, null)->toSelectSql();

        self::assertSame('SELECT * FROM "users" WHERE "deleted_at" IS NOT NULL', $compiled->sql);
        self::assertSame([], $compiled->params);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function inequalityOperators(): iterable
    {
        yield '!=' => ['!='];
        yield '<>' => ['<>'];
    }

    /**
     * A null placed in the predicate keeps its own position: the
     * placeholder it does not emit must not shift the bindings around it.
     */
    public function test_a_null_predicate_does_not_shift_the_bindings_around_it(): void
    {
        $compiled = $this->mysql()->table('users')
            ->where('tenant_id', '=', 7)
            ->where('deleted_at', '=', null)
            ->where('name', 'LIKE', '%alon%')
            ->toSelectSql();

        self::assertSame(
            'SELECT * FROM `users` WHERE `tenant_id` = ? AND `deleted_at` IS NULL AND `name` LIKE ?',
            $compiled->sql,
        );
        self::assertSame([7, '%alon%'], $compiled->params);
    }

    /** Every other operator against null is never true for any row, so it is refused. */
    public function test_a_null_value_with_any_other_operator_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Operator ">" cannot be used with a null value. SQL compares null through IS NULL (=) and '
            . 'IS NOT NULL (!=, <>) only; every other comparison against null is never true for any row.',
        );

        $this->mysql()->table('users')->where('score', '>', null);
    }

    public function test_where_in_rejects_a_null_member(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'whereIn() cannot take null in the value list for "id": SQL never matches a row against NULL, '
            . "so the null narrows the set silently. Use where('id', '=', null) for IS NULL.",
        );

        $this->mysql()->table('users')->whereIn('id', [1, null, 3]);
    }

    public function test_where_raw_binds_its_own_params_in_place(): void
    {
        $compiled = $this->mysql()->table('users')->whereRaw('YEAR(created_at) = ?', [2026])->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE YEAR(created_at) = ?', $compiled->sql);
        self::assertSame([2026], $compiled->params);
    }

    /**
     * The one test that actually matters for correctness, not just
     * structure: mixing where()/whereIn()/whereRaw() must produce bindings
     * in the exact order their "?" placeholders appear in the generated
     * SQL, not merely the right values in any order.
     */
    public function test_mixed_where_clauses_produce_bindings_in_the_exact_sql_order(): void
    {
        $compiled = $this->mysql()->table('orders')
            ->where('customer_id', '=', 7)
            ->whereRaw('YEAR(created_at) = ?', [2026])
            ->whereIn('status', ['pending', 'paid'])
            ->where('total', '>', 100)
            ->toSelectSql();

        self::assertSame(
            'SELECT * FROM `orders` WHERE `customer_id` = ? AND YEAR(created_at) = ? AND `status` IN (?, ?) AND `total` > ?',
            $compiled->sql,
        );
        self::assertSame([7, 2026, 'pending', 'paid', 100], $compiled->params);
    }

    public function test_join_renders_the_on_clause(): void
    {
        $compiled = $this->mysql()->table('orders')
            ->join('customers', 'orders.customer_id', '=', 'customers.id')
            ->toSelectSql();

        self::assertSame(
            'SELECT * FROM `orders` INNER JOIN `customers` ON `orders`.`customer_id` = `customers`.`id`',
            $compiled->sql,
        );
    }

    /**
     * Quoting "orders.total" as one backtick-wrapped identifier names a
     * column called "orders.total", which MySQL rejects with "Unknown
     * column", rather than the qualified reference `orders`.`total`.
     * Each dotted segment is quoted separately.
     */
    public function test_a_qualified_column_name_quotes_each_segment_separately(): void
    {
        $mysql = $this->mysql()->table('orders')->select('orders.total', 'users.name')->toSelectSql();
        self::assertSame('SELECT `orders`.`total`, `users`.`name` FROM `orders`', $mysql->sql);

        $postgres = $this->postgres()->table('orders')->select('orders.total', 'users.name')->toSelectSql();
        self::assertSame('SELECT "orders"."total", "users"."name" FROM "orders"', $postgres->sql);
    }

    public function test_select_raw_appends_to_explicit_columns(): void
    {
        $compiled = $this->mysql()->table('orders')
            ->select('day')
            ->selectRaw('COUNT(*) as total')
            ->toSelectSql();

        self::assertSame('SELECT `day`, COUNT(*) as total FROM `orders`', $compiled->sql);
    }

    public function test_select_raw_alone_drops_the_default_wildcard(): void
    {
        $compiled = $this->mysql()->table('orders')->selectRaw('COUNT(*) as total')->toSelectSql();

        self::assertSame('SELECT COUNT(*) as total FROM `orders`', $compiled->sql);
    }

    public function test_left_join_uses_the_left_keyword(): void
    {
        $compiled = $this->mysql()->table('orders')
            ->leftJoin('customers', 'orders.customer_id', '=', 'customers.id')
            ->toSelectSql();

        self::assertStringContainsString('LEFT JOIN', $compiled->sql);
    }

    public function test_order_by_quotes_the_column_and_uppercases_direction(): void
    {
        $compiled = $this->mysql()->table('users')->orderBy('name', 'desc')->toSelectSql();

        self::assertSame('SELECT * FROM `users` ORDER BY `name` DESC', $compiled->sql);
    }

    public function test_order_by_raw_is_not_quoted(): void
    {
        $compiled = $this->mysql()->table('users')->orderByRaw('RAND()')->toSelectSql();

        self::assertSame('SELECT * FROM `users` ORDER BY RAND()', $compiled->sql);
    }

    public function test_limit_and_offset_are_interpolated_as_plain_integers(): void
    {
        $compiled = $this->mysql()->table('users')->limit(20)->offset(40)->toSelectSql();

        self::assertSame('SELECT * FROM `users` LIMIT 20 OFFSET 40', $compiled->sql);
        self::assertSame([], $compiled->params);
    }

    public function test_count_ignores_order_limit_and_offset(): void
    {
        $spy = new PreparingSpyMysqlLink();

        new Query($spy)->table('users')
            ->where('active', '=', true)
            ->orderBy('name')
            ->limit(10)
            ->offset(20)
            ->count();

        self::assertSame('SELECT COUNT(*) AS aggregate FROM `users` WHERE `active` = ?', $spy->calls[0]->sql);
        self::assertSame([true], $spy->calls[0]->params);
    }

    public function test_update_binds_set_values_before_where_bindings(): void
    {
        $compiled = $this->mysql()->table('users')
            ->where('id', '=', 5)
            ->toUpdateSql(['name' => 'Alon', 'email' => 'alon@example.com']);

        self::assertSame('UPDATE `users` SET `name` = ?, `email` = ? WHERE `id` = ?', $compiled->sql);
        self::assertSame(['Alon', 'alon@example.com', 5], $compiled->params);
    }

    public function test_delete_binds_only_where_values(): void
    {
        $compiled = $this->mysql()->table('users')->where('id', '=', 5)->toDeleteSql();

        self::assertSame('DELETE FROM `users` WHERE `id` = ?', $compiled->sql);
        self::assertSame([5], $compiled->params);
    }

    /**
     * update() and delete() compile the table and the WHERE clause and
     * nothing else, so any other clause the caller accumulated is
     * refused rather than dropped; dropping one widens the statement to
     * every row the WHERE clause alone matches. The spy recording zero
     * calls proves the refusal happens before the link is reached.
     *
     * @param callable(Query): Query $build
     */
    #[DataProvider('clausesAMutationCannotCompile')]
    public function test_update_rejects_a_clause_it_cannot_compile(callable $build, string $clause): void
    {
        $spy = new SpyMysqlLink();
        $query = $build(new Query($spy)->table('users')->where('id', '=', 5));

        try {
            $query->update(['name' => 'Alon']);
            self::fail('update() was expected to throw.');
        } catch (QueryBuilderException $e) {
            self::assertSame(self::unsupportedMutationMessage('update()', $clause), $e->getMessage());
        }

        self::assertCount(0, $spy->calls);
    }

    /**
     * @param callable(Query): Query $build
     */
    #[DataProvider('clausesAMutationCannotCompile')]
    public function test_delete_rejects_a_clause_it_cannot_compile(callable $build, string $clause): void
    {
        $spy = new SpyMysqlLink();
        $query = $build(new Query($spy)->table('users')->where('id', '=', 5));

        try {
            $query->delete();
            self::fail('delete() was expected to throw.');
        } catch (QueryBuilderException $e) {
            self::assertSame(self::unsupportedMutationMessage('delete()', $clause), $e->getMessage());
        }

        self::assertCount(0, $spy->calls);
    }

    /**
     * @return iterable<string, array{callable(Query): Query, string}>
     */
    public static function clausesAMutationCannotCompile(): iterable
    {
        $other = static fn (): Query => new Query(new SpyMysqlLink())->table('orders')->select('user_id');
        $joins = 'join()/leftJoin()/joinOn()/joinSub()/crossJoin()';
        $projection = 'select()/selectAs()/selectRaw()/selectSub()/selectExists()';

        yield 'with()' => [static fn (Query $q) => $q->with('recent', $other()), 'with()/withRecursive()'];
        yield 'a table alias' => [static fn (Query $q) => $q->table('users', as: 'u'), 'a table() alias'];
        yield 'fromSub()' => [static fn (Query $q) => $q->fromSub($other(), 'o'), 'fromSub()'];
        yield 'distinct()' => [static fn (Query $q) => $q->distinct(), 'distinct()'];
        yield 'select()' => [static fn (Query $q) => $q->select('id'), $projection];
        yield 'selectRaw()' => [static fn (Query $q) => $q->selectRaw('COUNT(*) AS total'), $projection];
        yield 'selectSub()' => [static fn (Query $q) => $q->selectSub($other()->limit(1), 'last_order'), $projection];
        yield 'selectExists()' => [static fn (Query $q) => $q->selectExists($other(), 'has_orders'), $projection];
        yield 'join()' => [static fn (Query $q) => $q->join('orders', 'users.id', '=', 'orders.user_id'), $joins];
        yield 'leftJoin()' => [static fn (Query $q) => $q->leftJoin('orders', 'users.id', '=', 'orders.user_id'), $joins];
        yield 'crossJoin()' => [static fn (Query $q) => $q->crossJoin('orders'), $joins];
        yield 'groupBy()' => [static fn (Query $q) => $q->groupBy('team_id'), 'groupBy()/groupByRaw()'];
        yield 'having()' => [static fn (Query $q) => $q->having('team_id', '=', 1), 'having()/orHaving()/havingRaw()'];
        yield 'union()' => [static fn (Query $q) => $q->union($other()), 'union()/intersect()/except()'];
        yield 'orderBy()' => [static fn (Query $q) => $q->orderBy('name'), 'orderBy()/orderByRaw()'];
        yield 'orderByRaw()' => [static fn (Query $q) => $q->orderByRaw('name DESC'), 'orderBy()/orderByRaw()'];
        yield 'limit()' => [static fn (Query $q) => $q->limit(1), 'limit()'];
        yield 'offset()' => [static fn (Query $q) => $q->offset(1), 'offset()'];
        yield 'lockForShare()' => [static fn (Query $q) => $q->lockForShare(), 'lockForUpdate()/lockForShare()'];
    }

    private static function unsupportedMutationMessage(string $method, string $clause): string
    {
        return "{$method} compiles the table and the WHERE clause only, so {$clause} would be dropped from the "
            . 'statement and it would affect every row the WHERE clause matches. Build the mutation on a Query '
            . 'carrying only table() and where predicates.';
    }

    /** Every unsupported clause on the query is named, not just the first one found. */
    public function test_a_mutation_names_every_clause_it_cannot_compile(): void
    {
        try {
            $this->mysql()->table('users')->where('id', '=', 5)->orderBy('name')->limit(1)->toDeleteSql();
            self::fail('toDeleteSql() was expected to throw.');
        } catch (QueryBuilderException $e) {
            self::assertSame(
                self::unsupportedMutationMessage('delete()', 'orderBy()/orderByRaw(), limit()'),
                $e->getMessage(),
            );
        }
    }

    /**
     * A mutation with no predicate at all affects every row in the
     * table, so it is refused before the link is reached. The deliberate
     * whole-table statement is raw SQL through the connection itself.
     */
    public function test_a_mutation_without_a_predicate_is_refused(): void
    {
        $spy = new SpyMysqlLink();

        foreach ([static fn (Query $q) => $q->update(['name' => 'Alon']), static fn (Query $q) => $q->delete()] as $mutate) {
            try {
                $mutate(new Query($spy)->table('users'));
                self::fail('The mutation was expected to throw.');
            } catch (QueryBuilderException $e) {
                self::assertStringContainsString(
                    'needs a where predicate: with none it affects every row in the table, and an empty '
                    . 'whereGroup() adds none. Run a deliberate whole-table statement as raw SQL through the '
                    . 'connection itself.',
                    $e->getMessage(),
                );
            }
        }

        self::assertCount(0, $spy->calls);
    }

    /**
     * An empty raw fragment is a predicate the caller believes they
     * added and the compiler emits nothing for. Accepted, it would leave
     * a non-empty where list in front of a statement carrying no WHERE
     * clause, so update()/delete() would run against every row. It is
     * refused at whereRaw() instead, before either can be reached.
     *
     * @param callable(Query): Query $build
     */
    #[DataProvider('emptyRawPredicates')]
    public function test_an_empty_raw_predicate_cannot_stand_in_for_a_mutation_predicate(callable $build): void
    {
        $spy = new SpyMysqlLink();

        try {
            $build(new Query($spy)->table('users'))->delete();
            self::fail('whereRaw() was expected to throw.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(
                'whereRaw() needs a SQL fragment: an empty one compiles to no predicate at all, which '
                . 'would widen an update() or delete() to every row in the table.',
                $e->getMessage(),
            );
        }

        self::assertCount(0, $spy->calls);
    }

    /**
     * @return iterable<string, array{callable(Query): Query}>
     */
    public static function emptyRawPredicates(): iterable
    {
        yield 'empty string' => [static fn (Query $q) => $q->whereRaw('')];
        yield 'whitespace only' => [static fn (Query $q) => $q->whereRaw('   ')];
        yield 'newline only' => [static fn (Query $q) => $q->whereRaw("\n")];
    }

    /** Structured and raw WHERE clauses are what a mutation does compile, so they still run. */
    public function test_a_table_and_where_mutation_still_runs(): void
    {
        $spy = new SpyMysqlLink();

        $deleted = new Query($spy)->table('users')
            ->where('id', '=', 5)
            ->whereRaw('name IS NOT NULL')
            ->delete();

        self::assertSame('DELETE FROM `users` WHERE `id` = 5 AND name IS NOT NULL', $spy->calls[0]->sql);
        self::assertSame(0, $deleted);
    }

    public function test_postgres_dialect_quotes_identifiers_with_double_quotes(): void
    {
        $compiled = $this->postgres()->table('users')->where('id', '=', 1)->toSelectSql();

        self::assertSame('SELECT * FROM "users" WHERE "id" = ?', $compiled->sql);
    }

    /**
     * extractInsertedId() just forwards SqlResult::getLastInsertId():
     * a MySQL UNSIGNED BIGINT id past PHP_INT_MAX must pass through
     * exactly as its own canonical decimal string, never coerced.
     */
    public function test_my_sql_dialect_extract_inserted_id_preserves_a_string_beyond_php_int_max(): void
    {
        $result = new BufferedSqlResult([], 1, null, '18446744073709551615');

        self::assertSame('18446744073709551615', (new MySqlDialect())->extractInsertedId($result, 'id'));
    }

    /**
     * The end-to-end path (Query::insertGetId() through the real
     * dialect, against a real BufferedSqlResult carrying a MySQL
     * UNSIGNED BIGINT id past PHP_INT_MAX) must return the exact
     * preserved string unchanged, not a lossily-cast, silently wrong
     * int.
     */
    public function test_insert_get_id_returns_a_mysql_id_beyond_php_int_max_as_the_exact_string(): void
    {
        $link = new QueuedRowsMysqlLink([new BufferedSqlResult([], 1, null, '18446744073709551615')]);
        $query = new Query($link);

        self::assertSame('18446744073709551615', $query->insertGetId(['email' => 'alon@example.com']));
    }

    /** The common case still comes back as a real int, unaffected by the string-preservation path. */
    public function test_insert_get_id_returns_an_ordinary_mysql_id_as_an_int(): void
    {
        $link = new QueuedRowsMysqlLink([new BufferedSqlResult([], 1, null, 42)]);
        $query = new Query($link);

        self::assertSame(42, $query->insertGetId(['email' => 'alon@example.com']));
    }

    // --- where()'s operator, orderBy()'s direction, and join()'s type
    // are allow-listed, not interpolated into SQL directly. ---

    public function test_a_where_operator_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('users')->where('id', '= 1 OR 1=1 -- ', 5);
    }

    public function test_an_order_by_direction_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('users')->orderBy('id', 'ASC; DROP TABLE users -- ');
    }

    public function test_a_join_type_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('orders')->join('b', 'a.id', '= 1 UNION SELECT password FROM users WHERE 1', 'b.a_id');
    }

    public function test_a_join_operator_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('orders')->join('customers', 'orders.customer_id', '1=1; DROP TABLE users --', 'customers.id');
    }

    public function test_a_where_boolean_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('users')->where('tenant_id', '=', 7)->where('active', '=', 1, 'OR 1=1 OR');
    }

    public function test_a_where_in_boolean_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('users')->where('tenant_id', '=', 7)->whereIn('id', [1, 2], 'OR 1=1 OR');
    }

    public function test_a_where_raw_boolean_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->mysql()->table('users')->where('tenant_id', '=', 7)->whereRaw('active = 1', [], 'OR 1=1 OR');
    }

    public function test_an_allowed_where_operator_still_works_case_insensitively(): void
    {
        $compiled = $this->mysql()->table('users')->where('name', 'like', '%alon%')->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `name` LIKE ?', $compiled->sql);
        self::assertSame(['%alon%'], $compiled->params);
    }

    /** FULL has no MySQL-family form, and CROSS has its own crossJoin(), so join() accepts neither type. */
    #[DataProvider('joinTypesWithNoPortableForm')]
    public function test_a_join_type_the_compiler_cannot_produce_is_rejected(string $type): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Join type \"{$type}\" is not allowed. Use one of: INNER, LEFT, RIGHT.");

        $this->mysql()->table('orders')->join('customers', 'orders.customer_id', '=', 'customers.id', $type);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function joinTypesWithNoPortableForm(): iterable
    {
        yield 'FULL' => ['FULL'];
        yield 'CROSS' => ['CROSS'];
    }

    public function test_an_allowed_join_type_still_works_case_insensitively(): void
    {
        $compiled = $this->mysql()->table('orders')
            ->join('customers', 'orders.customer_id', '=', 'customers.id', 'left')
            ->toSelectSql();

        self::assertSame(
            'SELECT * FROM `orders` LEFT JOIN `customers` ON `orders`.`customer_id` = `customers`.`id`',
            $compiled->sql,
        );
    }

    public function test_an_allowed_where_boolean_still_works_case_insensitively(): void
    {
        $compiled = $this->mysql()->table('users')
            ->where('tenant_id', '=', 7)
            ->where('active', '=', 1, 'or')
            ->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `tenant_id` = ? OR `active` = ?', $compiled->sql);
        self::assertSame([7, 1], $compiled->params);
    }

    public function test_a_postgres_where_boolean_injection_attempt_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->postgres()->table('users')->where('tenant_id', '=', 7)->where('active', '=', 1, 'OR 1=1 OR');
    }

    public function test_where_in_with_an_empty_array_compiles_to_a_constant_false_predicate(): void
    {
        $compiled = $this->mysql()->table('users')->whereIn('id', [])->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE 1 = 0', $compiled->sql);
        self::assertSame([], $compiled->params);
    }

    public function test_where_in_with_an_empty_array_mixed_with_another_where_still_binds_correctly(): void
    {
        $compiled = $this->mysql()->table('users')
            ->where('active', '=', true)
            ->whereIn('id', [])
            ->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `active` = ? AND 1 = 0', $compiled->sql);
        self::assertSame([true], $compiled->params);
    }

    public function test_where_in_with_values_is_unaffected(): void
    {
        $compiled = $this->mysql()->table('users')->whereIn('id', [1, 2, 3])->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `id` IN (?, ?, ?)', $compiled->sql);
        self::assertSame([1, 2, 3], $compiled->params);
    }

    public function test_a_qualified_wildcard_leaves_the_star_segment_unquoted(): void
    {
        self::assertSame(
            'SELECT `orders`.* FROM `orders`',
            $this->mysql()->table('orders')->select('orders.*')->toSelectSql()->sql,
        );
        self::assertSame(
            'SELECT "orders".* FROM "orders"',
            $this->postgres()->table('orders')->select('orders.*')->toSelectSql()->sql,
        );
    }

    public function test_a_qualified_wildcard_can_be_combined_with_other_columns(): void
    {
        self::assertSame(
            'SELECT `orders`.*, `users`.`name` FROM `orders`',
            $this->mysql()->table('orders')->select('orders.*', 'users.name')->toSelectSql()->sql,
        );
    }

    public function test_limit_rejects_a_negative_value(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('limit() must be 0 or greater, got -1.');

        $this->mysql()->table('users')->limit(-1);
    }

    public function test_limit_of_zero_is_allowed(): void
    {
        self::assertSame(
            'SELECT * FROM `users` LIMIT 0',
            $this->mysql()->table('users')->limit(0)->toSelectSql()->sql,
        );
    }

    public function test_offset_rejects_a_negative_value(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('offset() must be 0 or greater, got -5.');

        $this->mysql()->table('users')->offset(-5);
    }

    public function test_paginate_rejects_a_non_positive_per_page(): void
    {
        $this->expectException(InvalidPaginationException::class);
        $this->expectExceptionMessage('paginate() needs a perPage of at least 1, got 0.');

        $this->mysql()->table('users')->paginate(0);
    }

    public function test_paginate_rejects_a_non_positive_page(): void
    {
        $this->expectException(InvalidPaginationException::class);
        $this->expectExceptionMessage('paginate() needs a page of at least 1, got 0.');

        $this->mysql()->table('users')->paginate(10, 0);
    }

    /**
     * An unordered query is a construction mistake, not a bad argument:
     * the server may return rows in any order, so page 2 can repeat or
     * skip rows from page 1.
     */
    public function test_paginate_refuses_a_query_with_no_order(): void
    {
        $spy = new SpyMysqlLink();

        try {
            new Query($spy)->table('users')->paginate(10);
            self::fail('paginate() was expected to throw.');
        } catch (QueryBuilderException $e) {
            self::assertSame(
                'paginate() needs an orderBy()/orderByRaw() on the query: without one the server may '
                . 'return rows in any order, so a later page can repeat or skip rows from an earlier one. '
                . 'Order by a key unique across the result set.',
                $e->getMessage(),
            );
        }

        self::assertCount(0, $spy->calls);
    }

    /**
     * A terminal read applies its own limit, offset, order, cursor and
     * projection to a clone, so the builder the caller still holds
     * compiles exactly as it did before the call.
     *
     * @param callable(Query): mixed $read
     */
    #[DataProvider('terminalReads')]
    public function test_a_terminal_read_leaves_the_callers_builder_unchanged(callable $read): void
    {
        $query = new Query(new QueuedRowsMysqlLink([
            new QueuedSqlResult([['id' => 1, 'aggregate' => 1], ['id' => 2, 'aggregate' => 1]]),
            new QueuedSqlResult([['id' => 1], ['id' => 2]]),
        ]))->table('users')->where('active', '=', true)->orderBy('id');

        $before = $query->toSelectSql();
        $read($query);
        $after = $query->toSelectSql();

        self::assertSame('SELECT * FROM `users` WHERE `active` = ? ORDER BY `id` ASC', $before->sql);
        self::assertSame($before->sql, $after->sql);
        self::assertSame($before->params, $after->params);
    }

    /**
     * @return iterable<string, array{callable(Query): mixed}>
     */
    public static function terminalReads(): iterable
    {
        yield 'first()' => [static fn (Query $q) => $q->first()];
        yield 'paginate()' => [static fn (Query $q) => $q->paginate(1, 2)];
    }

    /**
     * cursorPaginate() refuses a pre-existing order, so its own clone
     * check needs a builder without one.
     */
    public function test_cursor_paginate_leaves_the_callers_builder_unchanged(): void
    {
        $query = new Query(new SpyMysqlLink())->table('orders')->select('name')->where('status', '=', 'paid');

        $before = $query->toSelectSql();
        $query->cursorPaginate(2, '100', cursorColumn: 'id');

        self::assertSame('SELECT `name` FROM `orders` WHERE `status` = ?', $before->sql);
        self::assertSame($before->sql, $query->toSelectSql()->sql);
        self::assertSame($before->params, $query->toSelectSql()->params);
    }

    public function test_cursor_paginate_rejects_a_non_positive_per_page(): void
    {
        $this->expectException(InvalidPaginationException::class);
        $this->expectExceptionMessage('cursorPaginate() needs a perPage of at least 1, got 0.');

        $this->mysql()->table('users')->cursorPaginate(0, null);
    }

    /**
     * cursorPaginate() owns the ordering, limit and offset of the query
     * it runs, so any of the three set beforehand is rejected before the
     * database is touched; the spy recording zero calls is that proof.
     * An order is rejected whichever column it names, the cursor column
     * included, since a compiled order fragment cannot be told apart
     * from a conflicting one. limit(0) is rejected like any other limit:
     * unlike offset(0) it is not a no-op.
     *
     * @param callable(Query): Query $build
     */
    #[DataProvider('conflictingCursorClauses')]
    public function test_cursor_paginate_rejects_a_pre_existing_clause(callable $build, string $clause): void
    {
        $spy = new SpyMysqlLink();
        $query = $build(new Query($spy)->table('orders'));

        try {
            $query->cursorPaginate(20, null, cursorColumn: 'id');
            self::fail('cursorPaginate() was expected to throw.');
        } catch (InvalidPaginationException $e) {
            self::assertSame(
                "cursorPaginate() cannot combine with a pre-existing {$clause}: it orders by its own "
                . '$cursorColumn, derives its limit from perPage, and tracks position by the cursor alone. '
                . 'Pass perPage and cursor instead of setting those clauses yourself.',
                $e->getMessage(),
            );
        }

        self::assertCount(0, $spy->calls);
    }

    /**
     * @return iterable<string, array{callable(Query): Query, string}>
     */
    public static function conflictingCursorClauses(): iterable
    {
        yield 'orderBy()' => [static fn (Query $q) => $q->orderBy('name'), 'orderBy()/orderByRaw()'];
        yield 'orderByRaw()' => [static fn (Query $q) => $q->orderByRaw('name DESC'), 'orderBy()/orderByRaw()'];
        yield 'orderBy() on the cursor column' => [static fn (Query $q) => $q->orderBy('id'), 'orderBy()/orderByRaw()'];
        yield 'orderBy() on a selectRaw() alias' => [
            static fn (Query $q) => $q->select('id', 'name')->selectRaw('id * 2 AS rank_value')->orderBy('rank_value'),
            'orderBy()/orderByRaw()',
        ];
        yield 'limit()' => [static fn (Query $q) => $q->limit(3), 'limit(3)'];
        yield 'limit(0)' => [static fn (Query $q) => $q->limit(0), 'limit(0)'];
        yield 'offset() above zero' => [static fn (Query $q) => $q->offset(1), 'offset(1)'];
    }

    /**
     * offset(0) compiles to the same "skip nothing" SQL as no offset()
     * call at all, so it is the one pre-existing offset value accepted.
     */
    public function test_cursor_paginate_accepts_a_pre_existing_zero_offset(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('users')->offset(0)->cursorPaginate(20, null, cursorColumn: 'id');

        self::assertCount(1, $spy->calls);
    }

    /**
     * The cursor filter wraps the predicate the caller already built.
     * Appended flat instead, SQL precedence would apply it to the final
     * OR arm alone (`A OR B AND cursor`), so a row matching an earlier
     * arm would come back on every page.
     */
    public function test_cursor_paginate_parenthesizes_an_existing_or_predicate(): void
    {
        $spy = new SpyMysqlLink();

        new Query($spy)->table('orders')
            ->where('status', '=', 'paid')
            ->orWhere('status', '=', 'shipped')
            ->cursorPaginate(2, '100', cursorColumn: 'id');

        self::assertSame(
            'SELECT * FROM `orders` WHERE (`status` = ? OR `status` = ?) AND `id` > ? ORDER BY `id` ASC LIMIT 3',
            $spy->calls[0]->sql,
        );
        self::assertSame(['paid', 'shipped', '100'], $spy->calls[0]->params);
    }

    /**
     * The same grouping on Postgres, over a predicate mixing structured
     * where()/whereIn() calls with a raw fragment: the cursor value
     * still binds last, in the position its own "?" appears.
     */
    public function test_cursor_paginate_parenthesizes_a_mixed_raw_or_predicate_on_postgres(): void
    {
        $spy = new SpyPostgresLink();

        new Query($spy)->table('orders')
            ->where('status', '=', 'paid')
            ->whereRaw('LOWER(note) = ?', ['urgent'], 'OR')
            ->whereIn('region', ['eu', 'us'])
            ->cursorPaginate(2, '100', cursorColumn: 'id');

        self::assertSame(
            'SELECT * FROM "orders" WHERE ("status" = ? OR LOWER(note) = ? AND "region" IN (?, ?)) AND "id" > ? '
            . 'ORDER BY "id" ASC LIMIT 3',
            $spy->calls[0]->sql,
        );
        self::assertSame(['paid', 'urgent', 'eu', 'us', '100'], $spy->calls[0]->params);
    }

    /** With no where() calls of its own, the cursor is the whole predicate and needs no group. */
    public function test_cursor_paginate_without_an_existing_predicate_emits_the_cursor_alone(): void
    {
        $spy = new SpyMysqlLink();

        new Query($spy)->table('orders')->cursorPaginate(2, '100', cursorColumn: 'id');

        self::assertSame(
            'SELECT * FROM `orders` WHERE `id` > ? ORDER BY `id` ASC LIMIT 3',
            $spy->calls[0]->sql,
        );
        self::assertSame(['100'], $spy->calls[0]->params);
    }

    /**
     * cursorPaginate() reads nextCursor off the real cursor column, so
     * that column has to reach the SELECT list whatever the caller's own
     * projection asked to see.
     */
    public function test_cursor_paginate_adds_the_cursor_column_to_a_projection_that_omits_it(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('users')->select('name')->cursorPaginate(20, null, cursorColumn: 'id');

        self::assertCount(1, $spy->calls);
        self::assertSame(
            'SELECT `name`, `id` FROM `users` ORDER BY `id` ASC LIMIT 21',
            $spy->calls[0]->sql,
        );
    }

    /**
     * A projection of select expressions alone compiles no wildcard, so
     * it carries the cursor column no more than a listed projection that
     * omits it does: the column is selected for the cursor's sake and
     * taken back out of the delivered rows.
     */
    public function test_cursor_paginate_adds_the_cursor_column_to_an_expression_only_projection(): void
    {
        $link = new QueuedRowsMysqlLink([
            new QueuedSqlResult([
                ['amount' => 40, 'id' => 7],
                ['amount' => 60, 'id' => 8],
            ]),
        ]);

        $page = new Query($link)->table('orders')->selectAs('orders.total', 'amount')
            ->cursorPaginate(1, null, cursorColumn: 'id');

        self::assertSame(
            'SELECT `id`, `orders`.`total` AS `amount` FROM `orders` ORDER BY `id` ASC LIMIT 2',
            $link->calls[0]->sql,
        );
        self::assertSame('7', $page->nextCursor);
        self::assertSame([['amount' => 40]], $page->data);
    }

    /**
     * A listed projection that already delivers the cursor column's row
     * key is left as the caller wrote it: selecting the column a second
     * time would duplicate it, and the strip that follows removes the
     * key whatever put it there, taking the caller's own value with it.
     * A wildcard expands to the column under either spelling, and a
     * qualified `orders.id` arrives under the same bare `id` key an
     * unqualified one would.
     */
    #[DataProvider('projectionsCarryingTheCursorKey')]
    public function test_cursor_paginate_leaves_a_projection_that_already_delivers_the_cursor_key(string $column, string $sql): void
    {
        $link = new QueuedRowsMysqlLink([
            new QueuedSqlResult([['id' => 7], ['id' => 8]]),
        ]);

        $page = new Query($link)->table('orders')->select($column)->cursorPaginate(1, null, cursorColumn: 'id');

        self::assertSame($sql, $link->calls[0]->sql);
        self::assertSame('7', $page->nextCursor);
        self::assertSame([['id' => 7]], $page->data);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function projectionsCarryingTheCursorKey(): iterable
    {
        yield 'a bare wildcard' => ['*', 'SELECT * FROM `orders` ORDER BY `id` ASC LIMIT 2'];
        yield 'a qualified wildcard' => ['orders.*', 'SELECT `orders`.* FROM `orders` ORDER BY `id` ASC LIMIT 2'];
        yield 'the cursor column qualified' => ['orders.id', 'SELECT `orders`.`id` FROM `orders` ORDER BY `id` ASC LIMIT 2'];
    }

    public function test_cursor_paginate_does_not_duplicate_the_cursor_column_when_the_projection_already_has_it(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('users')->select('id', 'name')->cursorPaginate(20, null, cursorColumn: 'id');

        self::assertSame(
            'SELECT `id`, `name` FROM `users` ORDER BY `id` ASC LIMIT 21',
            $spy->calls[0]->sql,
        );
    }

    public function test_cursor_paginate_does_not_touch_the_default_wildcard_projection(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('users')->cursorPaginate(20, null, cursorColumn: 'id');

        self::assertSame(
            'SELECT * FROM `users` ORDER BY `id` ASC LIMIT 21',
            $spy->calls[0]->sql,
        );
    }
    /**
     * A qualified cursor column is reported by both MySQL and Postgres
     * under its bare name, which a join can collide with, so it is
     * additionally selected under the caller-supplied alias, appended to
     * whatever projection they already asked for rather than replacing
     * it.
     */
    public function test_cursor_paginate_appends_the_caller_supplied_alias_for_a_qualified_column(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('orders')->select('name')
            ->cursorPaginate(20, null, cursorColumn: 'orders.id', cursorAlias: 'order_cursor');

        self::assertSame(
            'SELECT `name`, `orders`.`id` AS `order_cursor` FROM `orders` ORDER BY `orders`.`id` ASC LIMIT 21',
            $spy->calls[0]->sql,
        );
    }

    /**
     * A cursor alias must never be what turns an untouched wildcard into
     * an explicit projection: compileSelectColumns() drops the default
     * "*" once something explicit exists, and the alias is appended
     * after that rule rather than through it.
     */
    public function test_cursor_paginate_keeps_the_default_wildcard_alongside_the_alias(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('orders')
            ->cursorPaginate(20, null, cursorColumn: 'orders.id', cursorAlias: 'order_cursor');

        self::assertSame(
            'SELECT *, `orders`.`id` AS `order_cursor` FROM `orders` ORDER BY `orders`.`id` ASC LIMIT 21',
            $spy->calls[0]->sql,
        );
    }

    /**
     * Guessing a row key for a qualified column is what silently lost a
     * same-named application column, so it is refused instead, with the
     * message naming the parameter that settles it.
     */
    public function test_cursor_paginate_refuses_a_qualified_column_with_no_alias(): void
    {
        $this->expectException(InvalidPaginationException::class);
        // The complete message, not a substring: a partial assertion
        // leaves the rest of the sentence (including the suggested
        // alias it derives) free to rot unnoticed.
        $this->expectExceptionMessage(
            'cursorPaginate() needs a $cursorAlias for the qualified cursor column "orders.id": both MySQL and '
            . 'Postgres report it under its bare name, which another selected column of that name would '
            . 'silently overwrite in the returned row. Pass a name nothing else in the projection uses '
            . "(cursorAlias: 'orders_id', say).",
        );

        new Query(new SpyMysqlLink())->table('orders')->cursorPaginate(20, null, cursorColumn: 'orders.id');
    }

    /**
     * The cursor comes out of the same result as the delivered rows:
     * one query, never two, which is what makes it impossible for the
     * cursor to name a row the caller was not handed. Asserted on the
     * recorded call count as much as on the value.
     */
    public function test_cursor_paginate_reads_the_cursor_from_the_delivered_row_in_one_query(): void
    {
        $link = new QueuedRowsMysqlLink([
            new QueuedSqlResult([
                ['name' => 'a', 'order_cursor' => 7],
                ['name' => 'b', 'order_cursor' => 8],
            ]),
        ]);

        $page = new Query($link)->table('orders')->select('name')
            ->cursorPaginate(1, null, cursorColumn: 'orders.id', cursorAlias: 'order_cursor');

        self::assertCount(1, $link->calls, 'The cursor must not cost a second round trip.');
        self::assertTrue($page->hasMore);
        self::assertSame('7', $page->nextCursor);
        self::assertSame([['name' => 'a']], $page->data, 'The alias must be stripped from the returned rows.');
    }

    /**
     * An alias is equally available for an *unqualified* column, which
     * is how a caller disambiguates a projection that already carries a
     * different column of that name.
     */
    public function test_cursor_paginate_accepts_an_alias_for_an_unqualified_column_too(): void
    {
        $link = new QueuedRowsMysqlLink([
            new QueuedSqlResult([
                ['id' => 'theirs', 'own_cursor' => 1],
                ['id' => 'theirs', 'own_cursor' => 2],
            ]),
        ]);

        $page = new Query($link)->table('orders')
            ->cursorPaginate(1, null, cursorColumn: 'id', cursorAlias: 'own_cursor');

        self::assertSame('1', $page->nextCursor);
        self::assertSame([['id' => 'theirs']], $page->data);
    }

    /**
     * A collision is destructive rather than confusing (the appended
     * cursor takes the key, and the cleanup that removes the alias
     * removes the caller's own column with it), and nothing after the
     * query can notice, since the key is present either way. The half of
     * it that is visible from the builder is refused before any SQL
     * runs.
     */
    public function test_cursor_paginate_refuses_an_alias_a_listed_column_already_answers_to(): void
    {
        $this->expectException(InvalidPaginationException::class);
        $this->expectExceptionMessage(
            'cursorPaginate()\'s $cursorAlias "row_cursor" is already the name of a column this query selects '
            . '("row_cursor"). The cursor is selected under that alias and stripped back out afterwards, so '
            . 'sharing the name would drop the column you asked for. Pick a name nothing else in the projection '
            . 'uses.',
        );

        new Query(new SpyMysqlLink())->table('orders')->select('id', 'row_cursor')
            ->cursorPaginate(20, null, cursorColumn: 'orders.id', cursorAlias: 'row_cursor');
    }

    /**
     * Both engines report a qualified column under its last segment, so
     * select('t.row_cursor') claims the same key as select('row_cursor')
     * and collides just as destructively.
     */
    public function test_cursor_paginate_refuses_an_alias_a_qualified_listed_column_answers_to(): void
    {
        $this->expectException(InvalidPaginationException::class);
        $this->expectExceptionMessage('is already the name of a column this query selects ("orders.row_cursor")');

        new Query(new SpyMysqlLink())->table('orders')->select('orders.row_cursor')
            ->cursorPaginate(20, null, cursorColumn: 'orders.id', cursorAlias: 'row_cursor');
    }

    /**
     * A wildcard is not a column the builder can read, so it must not be
     * mistaken for one; rejecting on its presence would refuse every
     * default projection.
     */
    public function test_cursor_paginate_does_not_mistake_a_wildcard_for_a_colliding_column(): void
    {
        $spy = new SpyMysqlLink();
        new Query($spy)->table('orders')->select('*', 'orders.*')
            ->cursorPaginate(20, null, cursorColumn: 'orders.id', cursorAlias: 'row_cursor');

        self::assertStringContainsString('AS `row_cursor`', $spy->calls[0]->sql);
    }

    /**
     * An alias the projection swallowed (a caller who picked a name
     * something else already claims) leaves no key to read the cursor
     * from: a clear error rather than a silently null cursor.
     */
    public function test_cursor_paginate_throws_when_the_alias_is_missing_from_the_returned_row(): void
    {
        $link = new QueuedRowsMysqlLink([
            new QueuedSqlResult([
                ['name' => 'a'],
                ['name' => 'b'],
            ]),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'cursorPaginate() could not read "order_cursor" back off the row it just returned. The cursor '
            . 'column has to reach the result under exactly that name for its value to be readable.',
        );

        new Query($link)->table('orders')
            ->cursorPaginate(1, null, cursorColumn: 'orders.id', cursorAlias: 'order_cursor');
    }
    public function test_insert_rejects_an_empty_data_array(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('insert() needs at least one column');

        $this->mysql()->table('users')->insert([]);
    }

    public function test_insert_get_id_rejects_an_empty_data_array(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('insertGetId() needs at least one column');

        $this->mysql()->table('users')->insertGetId([]);
    }

    public function test_update_rejects_an_empty_data_array(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('update() needs at least one column');

        $this->mysql()->table('users')->where('id', '=', 5)->toUpdateSql([]);
    }
}
