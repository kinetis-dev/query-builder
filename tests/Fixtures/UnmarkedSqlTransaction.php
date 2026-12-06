<?php

declare(strict_types=1);

namespace Kinetis\QueryBuilder\Tests\Fixtures;

use Kinetis\Persistence\Contract\SqlTransaction;

/** A transaction carrying neither the MysqlLink nor the PostgresLink marker. */
final class UnmarkedSqlTransaction implements SqlTransaction
{
    use RecordsCalls;

    /** @var list<callable(): void> registered, never run: this fixture models no commit outcome */
    public array $afterCommit = [];

    public function commit(): void
    {
    }

    public function rollback(): void
    {
    }

    public function afterCommit(callable $callback): void
    {
        $this->afterCommit[] = $callback;
    }

    public function isActive(): bool
    {
        return true;
    }
}
