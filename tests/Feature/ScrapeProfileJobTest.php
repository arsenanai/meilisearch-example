<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\ScraperContract;
use App\Jobs\ScrapeProfileJob;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

class ScrapeProfileJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_creates_profile_record(): void
    {
        $user = User::factory()->create();

        // Create a mock scraper instance
        $mockScraper = \Mockery::mock(ScraperContract::class);
        $mockScraper->shouldReceive('scrape')
            ->once()
            ->with('testuser')
            ->andReturn([
                'username'    => 'testuser',
                'name'        => 'Test User',
                'bio'         => 'A short bio.',
                'likes_count' => 12345,
            ]);

        // Bind the mock to the container
        $this->app->instance(ScraperContract::class, $mockScraper);

        $this->assertDatabaseCount('profiles', 0);

        ScrapeProfileJob::dispatchSync('testuser', $user->id, $user->email);

        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseHas('profiles', [
            'username'    => 'testuser',
            'name'        => 'Test User',
            'bio'         => 'A short bio.',
            'likes_count' => 12345,
            'email'       => $user->email,
        ]);
    }

    public function test_job_updates_existing_profile(): void
    {
        $user = User::factory()->create();
        Profile::factory()->create(['username' => 'testuser', 'name' => 'Old Name']);

        // Create a mock scraper instance
        $mockScraper = \Mockery::mock(ScraperContract::class);
        $mockScraper->shouldReceive('scrape')
            ->once()
            ->andReturn([
                'username'    => 'testuser',
                'name'        => 'New Name',
                'bio'         => 'Updated bio.',
                'likes_count' => 200_000,
            ]);

        // Bind the mock to the container
        $this->app->instance(ScraperContract::class, $mockScraper);

        ScrapeProfileJob::dispatchSync('testuser', $user->id, $user->email);

        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseHas('profiles', ['username' => 'testuser', 'name' => 'New Name']);
    }

    public function test_job_fails_gracefully_when_scraper_throws(): void
    {
        $user = User::factory()->create();

        // Create a mock scraper instance
        $mockScraper = \Mockery::mock(ScraperContract::class);
        $mockScraper->shouldReceive('scrape')
            ->once()
            ->andThrow(new \RuntimeException('Profile not found'));

        // Bind the mock to the container
        $this->app->instance(ScraperContract::class, $mockScraper);

        // Job should not throw — it catches and calls $this->fail() internally.
        $this->expectNotToPerformAssertions();
        ScrapeProfileJob::dispatchSync('nonexistent', $user->id, $user->email);
    }
}
