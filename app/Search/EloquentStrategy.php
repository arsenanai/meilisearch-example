<?php

declare(strict_types=1);

namespace App\Search;

use App\Models\Profile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Full-text search via Laravel Eloquent ORM (LIKE queries).
 *
 * On MySQL/MariaDB the session `MAX_EXECUTION_TIME` is set to enforce the
 * 1 000 ms cutoff before the query runs. On other drivers (e.g. SQLite in
 * tests) the timeout hint is silently skipped.
 */
final class EloquentStrategy implements SearchStrategy
{
    private const TIMEOUT_MS = 1_000;

    public function label(): string
    {
        return 'Eloquent';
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
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared('SET SESSION MAX_EXECUTION_TIME = ' . self::TIMEOUT_MS);
        }

        $like = "%{$query}%";

        $profiles = Profile::where('username', 'like', $like)
            ->orWhere('name', 'like', $like)
            ->orWhere('bio', 'like', $like)
            ->limit($limit)
            ->get(['id', 'username', 'name', 'bio', 'likes_count']);

        return [
            'profiles' => collect(),
            'count'    => $profiles->count(),
        ];
    }
}
