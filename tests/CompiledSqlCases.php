<?php

declare(strict_types=1);

namespace Kinetis\QueryBuilder\Tests;

use Closure;
use Kinetis\QueryBuilder\Conditions;
use Kinetis\QueryBuilder\Query;
use Kinetis\QueryBuilder\Tests\Fixtures\SpyMysqlLink;
use Kinetis\QueryBuilder\Tests\Fixtures\SpyPostgresLink;

/**
 * The builders CompiledSqlTest holds to their exact SQL: plain, with
 * HAVING, WITH, joins, a set operation and a raw "?", on both dialects.
 */
final class CompiledSqlCases
{
    /**
     * @return array<string, Closure(SpyMysqlLink|SpyPostgresLink): Query>
     */
    public static function builders(): array
    {
        return [
            'by id' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)->table('world')->where('id', '=', 7),
            'columns, order, limit, offset' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)
                ->table('users', 'u')
                ->select('id', 'u.name', 'orders.*')
                ->where('status', '=', 'active')
                ->orWhere('age', '>=', 18)
                ->where('deleted_at', '=', null)
                ->orderBy('name', 'desc')
                ->limit(10)
                ->offset(20),
            'grouped with having' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)
                ->table('orders')
                ->select('customer_id')
                ->selectRaw('SUM(total) AS total')
                ->where('state', 'like', 'paid%')
                ->groupBy('customer_id')
                ->having('customer_id', '>', 3)
                ->havingRaw('SUM(total) > 100', [], 'or'),
            'with a cte' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)
                ->with('recent', new Query($link)->table('orders')->where('created', '>', '2026-01-01'))
                ->table('recent')
                ->whereIn('id', [1, 2, 3]),
            'joins and groups' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)
                ->table('articles', 'a')
                ->join('users', 'users.id', '=', 'a.author_id')
                ->leftJoin('tags', 'tags.article_id', '=', 'a.id', 't')
                ->whereGroup(static fn (Conditions $c): Conditions => $c->where('a.state', '=', 'live')->orWhere('a.pinned', '=', true))
                ->whereNotIn('a.id', [])
                ->whereBetween('a.score', 1.5, 9),
            'a union' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)
                ->table('a')
                ->where('x', '<>', 1)
                ->union(new Query($link)->table('b')->where('y', '!=', 'z'), true)
                ->orderBy('x'),
            'a raw question mark' => static fn (SpyMysqlLink|SpyPostgresLink $link): Query => new Query($link)
                ->table('docs')
                ->whereRaw('meta ?? ?', ['key']),
        ];
    }

    /**
     * What each builder compiles to and sends: its select SQL, the calls
     * first(), get(), count() and exists() make on the link, in that
     * order, and its select SQL again afterwards.
     *
     * @return array<string, array{select: array{string, list<mixed>}, calls: list<array{string, string, list<mixed>}>, after: array{string, list<mixed>}}>
     */
    public static function outcomes(): array
    {
        $outcomes = [];

        foreach (self::builders() as $name => $build) {
            foreach (['mysql' => new SpyMysqlLink(), 'postgres' => new SpyPostgresLink()] as $dialect => $link) {
                $query = $build($link);
                $select = $query->toSelectSql();
                $query->first();
                $query->get();
                $query->count();
                $query->exists();
                $after = $query->toSelectSql();
                $calls = [];

                foreach ($link->calls as $call) {
                    $calls[] = [$call->method, $call->sql, $call->params];
                }

                $outcomes["{$name}, {$dialect}"] = [
                    'select' => [$select->sql, $select->params],
                    'calls' => $calls,
                    'after' => [$after->sql, $after->params],
                ];
            }
        }

        return $outcomes;
    }
}
