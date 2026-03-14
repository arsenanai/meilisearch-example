<?php

declare(strict_types=1);

namespace App\Search;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Full-text search via a raw SQL query.
 *
 * The MySQL optimizer hint `MAX_EXECUTION_TIME(N)` enforces the 1 000 ms cutoff
 * at the engine level. On non-MySQL drivers (e.g. SQLite in tests) the hint
 * block is treated as a standard SQL comment and silently ignored.
 */
final class RawSqlStrategy implements SearchStrategy
{
    private const TIMEOUT_MS = 1_000;

    public function label(): string
    {
        return 'Raw SQL';
    }

    public function timeoutMs(): int
    {
        return self::TIMEOUT_MS;
    }

    /**
     * @return array{profiles: Collection<int, never>, count: int}
     */
    public function search(string $query, int $limit): array
    {
        $like = "%{$query}%";

        $rows = DB::select(
            'SELECT /*+ MAX_EXECUTION_TIME(' . self::TIMEOUT_MS . ') */'
            . ' id, username, name, bio'
            . ' FROM profiles'
            . ' WHERE username LIKE ? OR name LIKE ? OR bio LIKE ?'
            . " LIMIT {$limit}",
            [$like, $like, $like],
        );

        return [
            'profiles' => collect(),
            'count'    => count($rows),
        ];
    }
}
