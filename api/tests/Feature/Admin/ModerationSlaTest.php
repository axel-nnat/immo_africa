<?php

use App\Console\Commands\WatchModerationSla;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Notifications\ModerationSlaAlertNotification;
use App\Services\Listings\ListingModerationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('envoie une alerte unique par seuil malgré le rejeu de la commande', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'moderation_submitted_at' => CarbonImmutable::parse('2026-10-04 10:00:00', 'UTC'),
    ]);
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-04 12:01:00', 'UTC'));
    config('moderation.timezone', 'UTC');
    Notification::fake();

    $this->artisan(WatchModerationSla::class)->assertSuccessful();
    $this->artisan(WatchModerationSla::class)->assertSuccessful();

    Notification::assertSentToTimes($admin, ModerationSlaAlertNotification::class, 2);
    expect($listing->fresh()->sla_warning_sent_at)->not->toBeNull()
        ->and($listing->fresh()->sla_breach_sent_at)->not->toBeNull();
    expect(class_implements(ModerationSlaAlertNotification::class))
        ->toContain(CriticalNotification::class);
    $notification = new ModerationSlaAlertNotification($listing->id, 'breached', 121);
    expect($notification->via($admin))->toBe([SmsChannel::class, PushChannel::class])
        ->and($notification->toPush($admin)['data'])->toBe([
            'listing_id' => (string) $listing->id,
            'state' => 'breached',
            'minutes' => '121',
        ]);
    $sms = $notification->toSms($admin);
    expect($sms)->toContain("#{$listing->id}")
        ->and(mb_strlen($sms))->toBeLessThanOrEqual(160);
})->after(function (): void {
    CarbonImmutable::setTestNow();
});

it('réinitialise les marqueurs SLA lors d’une nouvelle soumission', function (): void {
    $listing = Listing::factory()->draft()->create([
        'sla_warning_sent_at' => now()->subHour(),
        'sla_breach_sent_at' => now()->subMinutes(30),
    ]);

    app(ListingModerationService::class)->submit($listing);

    expect($listing->fresh()->status)->toBe(ListingStatus::PendingModeration)
        ->and($listing->fresh()->sla_warning_sent_at)->toBeNull()
        ->and($listing->fresh()->sla_breach_sent_at)->toBeNull();
});

it('planifie le surveillant SLA à la cadence configurée sans chevauchement', function (): void {
    $event = collect(app(Schedule::class)->events())
        ->first(static fn ($event): bool => str_contains($event->command, 'moderation:watch-sla'));

    if (! $event instanceof ScheduledEvent) {
        throw new RuntimeException('La commande SLA ne figure pas dans le planificateur.');
    }

    expect($event->expression)->toBe('*/10 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
