<?php

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Support\WaitsForMeilisearchIndexing;

uses(RefreshDatabase::class, WaitsForMeilisearchIndexing::class);

beforeEach(function () {
    config([
        'scout.driver' => 'meilisearch',
        'scout.queue' => false,
    ]);

    try {
        Http::timeout(1)->get(config('scout.meilisearch.host').'/health')->throw();
    } catch (Throwable) {
        $this->markTestSkipped('Meilisearch n’est pas joignable sur '.config('scout.meilisearch.host').'.');
    }

    $this->flushSearchIndexAndWait();
});

it('indexes approved listings and removes rejected or correction-requested listings', function () {
    Notification::fake();

    $owners = User::factory()->count(3)->create(['role' => 'owner']);
    $listings = $owners->map(fn (User $owner, int $index) => Listing::factory()
        ->for($owner, 'owner')
        ->create([
            'status' => ListingStatus::Published,
            'published_at' => now(),
            'title' => "Annonce modération test {$index}",
        ]));

    $ids = $listings->modelKeys();
    expect($this->waitUntilListingIdsIndexed($ids))->toBeTrue();

    foreach ($owners as $index => $owner) {
        Sanctum::actingAs($owner);
        $this->putJson("/api/v1/listings/{$listings[$index]->id}", ['price' => 95000 + $index])->assertOk();
    }

    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/moderation/listings/{$listings[0]->id}/approve")->assertOk();
    $this->postJson("/api/v1/admin/moderation/listings/{$listings[1]->id}/reject", [
        'reason_code' => 'incomplete_information',
        'message' => 'Veuillez compléter les informations du logement.',
    ])->assertOk();
    $this->postJson("/api/v1/admin/moderation/listings/{$listings[2]->id}/request-correction", [
        'message' => 'Veuillez préciser les équipements disponibles.',
    ])->assertOk();

    expect($this->waitUntilSearchable(function () use ($ids): bool {
        $raw = Listing::search('')
            ->options(['filter' => 'id IN ['.implode(',', $ids).']', 'limit' => count($ids)])
            ->raw();
        $indexedIds = collect($raw['hits'] ?? [])->pluck('id')->map(fn ($id) => (int) $id)->all();

        return in_array($ids[0], $indexedIds, true)
            && ! in_array($ids[1], $indexedIds, true)
            && ! in_array($ids[2], $indexedIds, true);
    }))->toBeTrue();
});
