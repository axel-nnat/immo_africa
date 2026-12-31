<?php

use App\Console\Commands\ApplyLatePenalties;
use App\Console\Commands\CheckSavedSearches;
use App\Console\Commands\CompleteBookings;
use App\Console\Commands\ExpireBookings;
use App\Console\Commands\FlagLateRentPayments;
use App\Console\Commands\SendBookingReviewReminders;
use App\Console\Commands\SendRentReminders;
use App\Console\Commands\WatchModerationSla;
use App\Http\Controllers\Api\V1\SiteStatsController;
use App\Jobs\ExpireBoostOrders;
use App\Jobs\Payments\RetryPendingPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ExpireBoostOrders)->everyFifteenMinutes();
Schedule::command(CheckSavedSearches::class)->daily();
Schedule::command(ExpireBookings::class)->everyFiveMinutes()->withoutOverlapping();
Schedule::command(CompleteBookings::class)
    ->dailyAt((string) config('bookings.completion_local_time', '12:00'))
    ->timezone((string) config('bookings.timezone', 'Africa/Douala'));
Schedule::command(SendBookingReviewReminders::class)
    ->dailyAt('13:00')
    ->timezone((string) config('bookings.timezone', 'Africa/Douala'))
    ->withoutOverlapping();
Schedule::command(WatchModerationSla::class)
    ->cron('*/'.(int) config('moderation.watch_interval_minutes', 10).' * * * *')
    ->withoutOverlapping();

// Loyers : rappel 3 jours avant, alerte après 5 jours, pénalité unique (Tome II 3.6, Tome III 1.6).
Schedule::command(SendRentReminders::class)->dailyAt('09:00');
Schedule::command(FlagLateRentPayments::class)->dailyAt('09:05');
Schedule::command(ApplyLatePenalties::class)->dailyAt('09:10');
Schedule::job(new RetryPendingPayments)->everyFiveMinutes()->withoutOverlapping();

// Statistiques de visite : gardées 13 mois.
Schedule::call(fn () => SiteStatsController::prune())->dailyAt('03:30')->name('prune-site-events');
