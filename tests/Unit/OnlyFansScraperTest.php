<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\OnlyFansScraper;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OnlyFansScraperTest extends TestCase
{
    private OnlyFansScraper $scraper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scraper = new OnlyFansScraper(userAgent: 'TestAgent/1.0', timeout: 5);
    }

    #[DataProvider('validUsernames')]
    public function test_valid_usernames_do_not_throw(string $username): void
    {
        $method = new \ReflectionMethod(OnlyFansScraper::class, 'validateUsername');
        $method->setAccessible(true);

        $this->expectNotToPerformAssertions();
        $method->invoke($this->scraper, $username);
    }

    #[DataProvider('invalidUsernames')]
    public function test_invalid_usernames_throw(string $username): void
    {
        $method = new \ReflectionMethod(OnlyFansScraper::class, 'validateUsername');
        $method->setAccessible(true);

        $this->expectException(\InvalidArgumentException::class);
        $method->invoke($this->scraper, $username);
    }

    public function test_sanitize_strips_html_tags(): void
    {
        $method = new \ReflectionMethod(OnlyFansScraper::class, 'sanitize');
        $method->setAccessible(true);

        // strip_tags removes HTML tags but not their content
        $result = $method->invoke($this->scraper, '<b>Hello</b> World');

        $this->assertSame('Hello World', $result);
    }

    public function test_sanitize_returns_null_for_empty_string(): void
    {
        $method = new \ReflectionMethod(OnlyFansScraper::class, 'sanitize');
        $method->setAccessible(true);

        $this->assertNull($method->invoke($this->scraper, '   '));
        $this->assertNull($method->invoke($this->scraper, null));
    }

    public static function validUsernames(): array
    {
        return [
            ['john_doe'],
            ['Jane-Smith'],
            ['user.name123'],
            ['a'],
        ];
    }

    public static function invalidUsernames(): array
    {
        return [
            [''],
            ['../etc/passwd'],
            ['user name'],
            [str_repeat('a', 51)],
            ['user@domain.com'],
            ['<script>alert(1)</script>'],
        ];
    }
}
