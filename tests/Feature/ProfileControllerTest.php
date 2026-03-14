<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ScrapeProfileJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected(): void
    {
        $this->get('/profiles')->assertRedirect('/login');
        $this->post('/profiles', ['username' => 'test'])->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_profiles_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profiles')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Profiles/Index'));
    }

    public function test_post_dispatches_scrape_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profiles', ['username' => 'validuser'])
            ->assertRedirect();

        Queue::assertPushedOn('scraping', ScrapeProfileJob::class);
    }

    public function test_post_rejects_invalid_username(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profiles', ['username' => '../etc/passwd'])
            ->assertSessionHasErrors('username');
    }

    public function test_post_rejects_empty_username(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profiles', ['username' => ''])
            ->assertSessionHasErrors('username');
    }

    // ------------------------------------------------------------------ //
    // Benchmark endpoint
    // ------------------------------------------------------------------ //

    public function test_benchmark_requires_authentication(): void
    {
        // getJson sets Accept: application/json — Laravel returns 401 instead of a redirect.
        $this->getJson('/profiles/benchmark?method=meilisearch&q=test')
            ->assertUnauthorized();
    }

    public function test_benchmark_returns_400_for_unknown_method(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/profiles/benchmark?method=unknown&q=test')
            ->assertStatus(400)
            ->assertJson(['error' => 'Unknown method']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('benchmarkMethods')]
    public function test_benchmark_returns_valid_structure_for_each_method(string $method): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson("/profiles/benchmark?method={$method}&q=test&limit=5")
            ->assertOk()
            ->assertJsonStructure(['method', 'timeout_ms', 'time', 'ns', 'count', 'profiles']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function benchmarkMethods(): array
    {
        return [
            'meilisearch' => ['meilisearch'],
            'eloquent'    => ['eloquent'],
            'rawsql'      => ['rawsql'],
            'pdo'         => ['pdo'],
        ];
    }

    public function test_benchmark_timeout_ms_is_1000_for_all_methods(): void
    {
        $user = User::factory()->create();

        foreach (['meilisearch', 'eloquent', 'rawsql', 'pdo'] as $method) {
            $this->actingAs($user)
                ->getJson("/profiles/benchmark?method={$method}&q=test")
                ->assertOk()
                ->assertJson(['timeout_ms' => 1_000]);
        }
    }
}
