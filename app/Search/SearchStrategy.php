<?php

declare(strict_types=1);

namespace App\Search;

interface SearchStrategy
{
    /**
     * Human-readable label shown in the benchmark table.
     */
    public function label(): string;

    /**
     * Maximum milliseconds this strategy will spend searching before aborting.
     */
    public function timeoutMs(): int;

    /**
     * Run the search and return matched profiles plus a total count.
     *
     * @return array{profiles: \Illuminate\Support\Collection<int, mixed>, count: int}
     */
    public function search(string $query, int $limit): array;
}
