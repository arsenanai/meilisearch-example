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
}
