<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\ScraperContract;
use App\Services\OnlyFansScraper;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind the interface so the job and tests depend on the contract, not the final class.
        $this->app->singleton(ScraperContract::class, function () {
            return new OnlyFansScraper(
                userAgent: config('scraper.user_agent'),
                timeout:   config('scraper.timeout'),
            );
        });
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Horizon::auth(function ($request) {
            // Always require the user to be logged in first.
            // In local env any authenticated user may access the dashboard.
            // In production, restrict to a designated admin email.
            return $request->user() !== null && (
                app()->environment('local')
                || $request->user()->email === config('horizon.admin_email')
            );
        });
    }
}
