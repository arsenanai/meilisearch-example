<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ScraperContract;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Scrapes a public OnlyFans profile page and returns structured data.
 *
 * Security notes:
 *  - No credentials are stored in code; all config comes from .env.
 *  - The username is validated before use to prevent SSRF.
 *  - HTTP response is treated as untrusted input; only whitelisted fields are returned.
 */
final class OnlyFansScraper implements ScraperContract
{
    private const BASE_URL = 'https://onlyfans.com';

    private const USERNAME_PATTERN = '/^[a-zA-Z0-9_\-\.]{1,50}$/';

    public function __construct(
        private readonly string $userAgent,
        private readonly int $timeout,
    ) {
    }

    /**
     * @return array{username: string, name: string|null, bio: string|null, likes_count: int}
     */
    public function scrape(string $username): array
    {
        $this->validateUsername($username);

        $html = $this->fetchProfileHtml($username);

        return $this->parseProfile($html, $username);
    }

    private function validateUsername(string $username): void
    {
        if (! preg_match(self::USERNAME_PATTERN, $username)) {
            throw new \InvalidArgumentException(
                "Invalid OnlyFans username: [{$username}]"
            );
        }
    }

    private function fetchProfileHtml(string $username): string
    {
        $url = self::BASE_URL . '/' . $username;

        try {
            $response = Http::withHeaders([
                'User-Agent' => $this->userAgent,
                'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
            ])
            ->timeout($this->timeout)
            ->get($url);

            if ($response->status() === 404) {
                throw new \RuntimeException("OnlyFans profile not found: [{$username}]");
            }

            $response->throw();

            return $response->body();
        } catch (RequestException $e) {
            Log::warning('OnlyFansScraper HTTP error', [
                'username' => $username,
                'status'   => $e->response->status(),
            ]);

            throw new \RuntimeException(
                "Failed to fetch profile [{$username}]: HTTP {$e->response->status()}",
                previous: $e,
            );
        }
    }

    /**
     * @return array{username: string, name: string|null, bio: string|null, likes_count: int}
     */
    private function parseProfile(string $html, string $username): array
    {
        $jsonLd = $this->extractJsonLd($html);
        if ($jsonLd !== null) {
            return [
                'username'    => $username,
                'name'        => $this->sanitize($jsonLd['name'] ?? null),
                'bio'         => $this->sanitize($jsonLd['description'] ?? null),
                'likes_count' => (int) ($jsonLd['interactionStatistic']['userInteractionCount'] ?? 0),
            ];
        }

        $crawler = new Crawler($html);
        $ogTitle = $this->metaContent($crawler, 'og:title');
        $ogDesc  = $this->metaContent($crawler, 'og:description');

        if ($ogTitle !== null) {
            return [
                'username'    => $username,
                'name'        => $this->sanitize($ogTitle),
                'bio'         => $this->sanitize($ogDesc),
                'likes_count' => 0,
            ];
        }

        $name = $this->trySelector($crawler, '.g-user-name');
        $bio  = $this->trySelector($crawler, '.b-profile__main-info .m-bio-text');

        return [
            'username'    => $username,
            'name'        => $this->sanitize($name),
            'bio'         => $this->sanitize($bio),
            'likes_count' => 0,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonLd(string $html): ?array
    {
        if (! preg_match('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/si', $html, $matches)) {
            return null;
        }

        $data = json_decode($matches[1], true);

        return is_array($data) ? $data : null;
    }

    private function metaContent(Crawler $crawler, string $property): ?string
    {
        try {
            $node = $crawler->filter("meta[property=\"{$property}\"]");

            return $node->count() > 0 ? $node->attr('content') : null;
        } catch (\Exception) {
            return null;
        }
    }

    private function trySelector(Crawler $crawler, string $selector): ?string
    {
        try {
            $node = $crawler->filter($selector);

            return $node->count() > 0 ? $node->text() : null;
        } catch (\Exception) {
            return null;
        }
    }

    private function sanitize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim(strip_tags($value)) ?: null;
    }
}
