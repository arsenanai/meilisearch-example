<?php

declare(strict_types=1);

namespace App\Search;

use App\Models\Profile;
use Illuminate\Support\Collection;

/**
 * Full-text search via Laravel Scout + Meilisearch.
 *
 * The 1 000 ms search cutoff is enforced at the Meilisearch index level through
 * the `searchCutoffMs` setting in config/scout.php. Apply it once by running:
 *   php artisan scout:sync-index-settings
 */
final class MeilisearchStrategy implements SearchStrategy
{
    private const TIMEOUT_MS = 1_000;

    public function label(): string
    {
        return 'Meilisearch';
    }

    public function timeoutMs(): int
    {
        return self::TIMEOUT_MS;
    }

    /**
     * @return array{profiles: Collection<int, Profile>, count: int}
     */
    public function search(string $query, int $limit): array
    {
        $collection = Profile::search($query)->take($limit)->get();

        return [
            'profiles' => $collection->values(),
            'count'    => $collection->count(),
        ];
    }
}
