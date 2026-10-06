<?php

use App\Enums\ListingStatus;
use App\Enums\UsageClass;
use App\Jobs\ProcessSavedSearchCheck;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\SavedSearchAlertNotification;
use App\Services\Search\SavedSearchMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Support\WaitsForMeilisearchIndexing;

uses(RefreshDatabase::class, WaitsForMeilisearchIndexing::class);

beforeEach(function () {
    config([
        'scout.driver' => 'meilisearch',
        'scout.queue' => false,
    ]);

    try {
        Http::timeout(1)->get(config('scout.meilisearch.host').'/health')->throw();
    } catch (\Throwable) {
        $this->markTestSkipped(
            'Meilisearch n\'est pas joignable sur '.config('scout.meilisearch.host')
            .' — démarrez le service local avant de lancer ce fichier de test.'
        );
    }

    $this->flushSearchIndexAndWait();
});

afterEach(function () {
    Carbon::setTestNow();
});

function publishListingForAlert(array $attributes = []): Listing
{
    return Listing::factory()->create([
        'status' => ListingStatus::Published,
        'published_at' => now(),
        ...$attributes,
    ]);
}

it('ne notifie jamais les annonces publiées avant la création de l\'alerte', function () {
    Notification::fake();

    Carbon::setTestNow('2026-08-01 08:00:00');
    publishListingForAlert([
        'usage_class' => UsageClass::Residential,
        'city' => 'Douala',
        'title' => 'Ancienne annonce, avant l\'alerte',
    ]);
    $this->waitUntilPublishedAtLeast(1);

    Carbon::setTestNow('2026-08-10 08:00:00');
    $user = User::factory()->create();
    $savedSearch = $user->savedSearches()->create([
        'name' => 'Alerte Douala',
        'criteria' => ['usage_class' => 'residential', 'city' => 'Douala'],
        'is_active' => true,
    ]);

    Carbon::setTestNow('2026-08-11 08:00:00');
    $result = app(SavedSearchMatchingService::class)->check($savedSearch);

    expect($result['total'])->toBe(0);
    Notification::assertNothingSent();
    expect($savedSearch->fresh()->last_checked_at)->not->toBeNull();
});

it('notifie une correspondance publiée après la création de l\'alerte', function () {
    Notification::fake();

    Carbon::setTestNow('2026-08-10 08:00:00');
    $user = User::factory()->create();
    $savedSearch = $user->savedSearches()->create([
        'name' => 'Alerte Douala',
        'criteria' => ['usage_class' => 'residential', 'city' => 'Douala'],
        'is_active' => true,
    ]);

    Carbon::setTestNow('2026-08-11 08:00:00');
    publishListingForAlert([
        'usage_class' => UsageClass::Residential,
        'city' => 'Douala',
        'title' => 'Nouvelle annonce après l\'alerte',
    ]);
    $this->waitUntilPublishedAtLeast(1);

    Carbon::setTestNow('2026-08-12 08:00:00');
    $result = app(SavedSearchMatchingService::class)->check($savedSearch);

    expect($result['total'])->toBe(1);
    expect($result['notified'])->toBeTrue();
    Notification::assertSentTo($user, SavedSearchAlertNotification::class);
});

it('n\'envoie pas de notification quand aucune correspondance', function () {
    Notification::fake();

    $user = User::factory()->create();
    $savedSearch = $user->savedSearches()->create([
        'name' => 'Alerte sans résultat',
        'criteria' => ['usage_class' => 'business', 'city' => 'Kribi'],
        'is_active' => true,
    ]);

    $result = app(SavedSearchMatchingService::class)->check($savedSearch);

    expect($result['total'])->toBe(0);
    expect($result['notified'])->toBeFalse();
    Notification::assertNothingSent();
    // last_checked_at avance quand même — sémantique "vérifié", pas
    // seulement "trouvé quelque chose" (docs/decisions/0022).
    expect($savedSearch->fresh()->last_checked_at)->not->toBeNull();
});

it('ne notifie pas deux fois la même annonce lors d\'une deuxième vérification', function () {
    Notification::fake();

    Carbon::setTestNow('2026-08-10 08:00:00');
    $user = User::factory()->create();
    $savedSearch = $user->savedSearches()->create([
        'name' => 'Alerte Douala',
        'criteria' => ['usage_class' => 'residential', 'city' => 'Douala'],
        'is_active' => true,
    ]);

    Carbon::setTestNow('2026-08-11 08:00:00');
    publishListingForAlert(['usage_class' => UsageClass::Residential, 'city' => 'Douala']);
    $this->waitUntilPublishedAtLeast(1);

    Carbon::setTestNow('2026-08-12 08:00:00');
    app(SavedSearchMatchingService::class)->check($savedSearch->fresh());
    Notification::assertSentToTimes($user, SavedSearchAlertNotification::class, 1);

    // Deuxième vérification, aucune nouvelle annonce entre-temps.
    Carbon::setTestNow('2026-08-13 08:00:00');
    $result = app(SavedSearchMatchingService::class)->check($savedSearch->fresh());

    expect($result['total'])->toBe(0);
    Notification::assertSentToTimes($user, SavedSearchAlertNotification::class, 1); // toujours 1, pas 2.
});

it('ne met en file que les alertes actives', function () {
    Bus::fake();

    $user = User::factory()->create();
    $user->savedSearches()->create([
        'name' => 'Active',
        'criteria' => ['usage_class' => 'residential'],
        'is_active' => true,
    ]);
    $user->savedSearches()->create([
        'name' => 'En pause',
        'criteria' => ['usage_class' => 'residential'],
        'is_active' => false,
    ]);

    $this->artisan('app:check-saved-searches')->assertSuccessful();

    Bus::assertDispatchedTimes(ProcessSavedSearchCheck::class, 1);
    Bus::assertDispatched(fn (ProcessSavedSearchCheck $job) => $job->savedSearch->name === 'Active');
});
