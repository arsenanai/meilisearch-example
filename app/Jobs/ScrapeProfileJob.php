<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\ScraperContract;
use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScrapeProfileJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public int $timeout = 120;

    public function __construct(
        public readonly string $username,
        public readonly int $userId,
        public readonly string $email,
    ) {
    }

    public function handle(ScraperContract $scraper): void
    {
        try {
            $data = $scraper->scrape($this->username);
        } catch (\RuntimeException $e) {
            Log::error('ScrapeProfileJob failed', [
                'username' => $this->username,
                'error'    => $e->getMessage(),
            ]);

            $this->fail($e);

            return;
        }

        Profile::updateOrCreate(
            ['username' => $this->username],
            [
                'user_id'         => $this->userId,
                'name'            => $data['name'],
                'bio'             => $data['bio'],
                'email'           => $this->email,
                'likes_count'     => $data['likes_count'],
                'last_scraped_at' => now(),
            ],
        );
    }

    public function queue(): string
    {
        return 'scraping';
    }
}
