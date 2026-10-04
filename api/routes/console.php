<?php

use App\Console\Commands\CheckSavedSearches;
use App\Console\Commands\WatchModerationSla;
use App\Jobs\ExpireBoostOrders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ExpireBoostOrders)->everyFifteenMinutes();
Schedule::command(WatchModerationSla::class)
    ->cron('*/'.(int) config('moderation.watch_interval_minutes', 10).' * * * *')
    ->withoutOverlapping();
Schedule::command(CheckSavedSearches::class)->daily();
