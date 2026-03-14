<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ScraperContract;
use Faker\Factory;

/**
 * Generates realistic fake profile data for a given username.
 *
 * Used instead of live HTTP scraping so the full pipeline (queue → scrape →
 * store → Scout index → search) works end-to-end in any environment.
 * The Faker seed is derived from the username so the same username always
 * produces the same profile data.
 */
final class FakeProfileScraper implements ScraperContract
{
    /**
     * @return array{username: string, name: string|null, bio: string|null, likes_count: int}
     */
    public function scrape(string $username): array
    {
        $faker = Factory::create();
        $faker->seed(crc32($username));

        return [
            'username'    => $username,
            'name'        => $faker->name(),
            'bio'         => $faker->sentence(rand(8, 20)),
            'likes_count' => $faker->numberBetween(100, 2_000_000),
        ];
    }
}
