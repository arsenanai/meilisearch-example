<?php

declare(strict_types=1);

namespace App\Contracts;

interface ScraperContract
{
    /**
     * Scrape a public profile by username.
     *
     * @param  string  $username  The OnlyFans username (already validated).
     * @return array{username: string, name: string|null, bio: string|null, likes_count: int}
     *
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function scrape(string $username): array;
}
