<?php

use App\Jobs\ScrapeProfileJob;
use App\Models\Profile;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function (): void {
    Profile::query()
        ->highEngagement()
        ->get()
        ->each(function (Profile $profile): void {
            ScrapeProfileJob::dispatch(
                username: $profile->username,
                userId:   $profile->user_id,
                email:    $profile->email,
            )->onQueue('scraping');
        });
})->daily()->name('scrape-high-engagement')->withoutOverlapping();

Schedule::call(function (): void {
    Profile::query()
        ->lowEngagement()
        ->get()
        ->each(function (Profile $profile): void {
            ScrapeProfileJob::dispatch(
                username: $profile->username,
                userId:   $profile->user_id,
                email:    $profile->email,
            )->onQueue('scraping');
        });
})->cron('0 0 */3 * *')->name('scrape-low-engagement')->withoutOverlapping();
