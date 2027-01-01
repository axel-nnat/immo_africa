<?php

use App\Enums\ListingStatus;
use App\Models\ContactRequest;
use App\Models\Listing;
use App\Models\OwnerContact;
use App\Models\SiteEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
| Détails des biens, bien loué, photos, annonces similaires, favoris, lieux
| proches, suivi des demandes, alertes Telegram, fiches propriétaires.
*/

function teamMember(): User
{
    return User::factory()->create(['role' => 'admin', 'phone' => '+237690000055']);
}

function listingPayload(array $overrides = []): array
{
    return [
        'usage_class' => 'residential',
        'property_type' => 'apartment',
        'price_period' => 'month',
        'title' => 'Appartement 2 chambres',
        'price' => 90000,
        'city' => 'Douala',
        'neighborhood' => 'Bonapriso',
        'lat' => 4.03,
        'lng' => 9.69,
        ...$overrides,
    ];
}

it('enregistre les détails utiles et écarte les valeurs inconnues', function () {
    Sanctum::actingAs(teamMember());

    $response = $this->postJson('/api/v1/listings', listingPayload([
        'details' => ['bedrooms' => 2, 'bathrooms' => 1, 'furnished' => true, 'advance_months' => 6, 'electricity' => 'prepaid_own', 'water' => 'forage', 'guard' => true],
        'available_from' => '2027-02-01',
    ]))->assertCreated();

    $response->assertJsonPath('data.details.bedrooms', 2)
        ->assertJsonPath('data.details.furnished', true)
        ->assertJsonPath('data.details.electricity', 'prepaid_own')
        ->assertJsonPath('data.available_from', '2027-02-01');

    $this->postJson('/api/v1/listings', listingPayload(['details' => ['electricity' => 'solaire']]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['details.electricity']);
});

it('affiche « Prix en baisse » avec l’ancien prix quand le loyer baisse', function () {
    $admin = teamMember();
    $listing = Listing::factory()->create(['owner_id' => $admin->id, 'price' => 100000, 'published_at' => now()->subDays(3)]);
    Sanctum::actingAs($admin);

    $this->putJson("/api/v1/listings/{$listing->id}", ['price' => 85000])->assertOk();

    $this->getJson("/api/v1/listings/{$listing->id}")
        ->assertJsonPath('data.price', 85000)
        ->assertJsonPath('data.previous_price', 100000);
});

it('marque un bien comme loué : hors recherche, page visible avec la date', function () {
    $admin = teamMember();
    $listing = Listing::factory()->create(['owner_id' => $admin->id]);
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/listings/{$listing->id}/rented")->assertOk();

    expect($listing->fresh()->status)->toBe(ListingStatus::Archived);
    auth()->forgetGuards();
    $this->getJson("/api/v1/listings/{$listing->id}")->assertOk()->assertJsonPath('data.status', 'archived');
    expect($this->getJson("/api/v1/listings/{$listing->id}")->json('data.rented_at'))->not->toBeNull();
});

it('duplique une annonce en brouillon, sans ses photos', function () {
    $admin = teamMember();
    $listing = Listing::factory()->create(['owner_id' => $admin->id, 'title' => 'Studio A', 'details' => ['bedrooms' => 1]]);
    Sanctum::actingAs($admin);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/duplicate")->assertCreated();

    $copy = Listing::find($response->json('data.id'));
    expect($copy->title)->toBe('Studio A (copie)')
        ->and($copy->status)->toBe(ListingStatus::Draft)
        ->and($copy->photo_urls)->toBeNull()
        ->and($copy->details['bedrooms'])->toBe(1);
});

it('change l’ordre des photos : la première devient la couverture', function () {
    $admin = teamMember();
    $listing = Listing::factory()->create(['owner_id' => $admin->id, 'photo_urls' => [
        ['id' => 'p1', 'order' => 0, 'thumbnail_url' => 'https://img.test/1.jpg'],
        ['id' => 'p2', 'order' => 1, 'thumbnail_url' => 'https://img.test/2.jpg'],
    ]]);
    Sanctum::actingAs($admin);

    $this->putJson("/api/v1/listings/{$listing->id}/photos/order", ['ids' => ['p2', 'p1']])->assertOk();
    expect(array_column($listing->fresh()->photo_urls, 'id'))->toBe(['p2', 'p1']);

    $this->putJson("/api/v1/listings/{$listing->id}/photos/order", ['ids' => ['p2']])->assertStatus(409);
});

it('propose des annonces similaires et les cartes des favoris', function () {
    $listing = Listing::factory()->create(['city' => 'Douala', 'price' => 100000]);
    $close = Listing::factory()->create(['city' => 'Douala', 'price' => 95000]);
    Listing::factory()->create(['city' => 'Yaoundé', 'price' => 100000]);
    $hidden = Listing::factory()->create(['city' => 'Douala', 'price' => 100000, 'status' => ListingStatus::Draft]);

    $ids = collect($this->getJson("/api/v1/listings/{$listing->id}/similar")->assertOk()->json('data.items'))->pluck('id');
    expect($ids->all())->toBe([$close->id]);

    $cards = $this->getJson("/api/v1/listings/cards?ids={$close->id},{$hidden->id},{$listing->id}")->assertOk()->json('data.items');
    expect(collect($cards)->pluck('id')->all())->toBe([$close->id, $listing->id]);
});

it('liste les lieux utiles les plus proches et les garde en cache', function () {
    Http::fake(['overpass-api.de/*' => Http::response(['elements' => [
        ['type' => 'node', 'lat' => 4.0301, 'lon' => 9.6901, 'tags' => ['amenity' => 'pharmacy', 'name' => 'Pharmacie du Rond-point']],
        ['type' => 'node', 'lat' => 4.0350, 'lon' => 9.6950, 'tags' => ['amenity' => 'pharmacy', 'name' => 'Plus loin']],
        ['type' => 'way', 'center' => ['lat' => 4.032, 'lon' => 9.691], 'tags' => ['amenity' => 'school']],
    ]])]);
    $listing = Listing::factory()->create(['lat' => 4.03, 'lng' => 9.69]);

    $places = $this->getJson("/api/v1/listings/{$listing->id}/nearby")->assertOk()->json('data.places');
    $this->getJson("/api/v1/listings/{$listing->id}/nearby")->assertOk();

    expect($places)->toHaveCount(2)
        ->and($places[0]['name'])->toBe('Pharmacie du Rond-point')
        ->and($places[1]['label'])->toBe('École');
    Http::assertSentCount(1);
});

it('suit une demande de contact : étape et note', function () {
    Sanctum::actingAs(teamMember());
    $contact = ContactRequest::create(['name' => 'Paul', 'phone' => '+237677000000']);

    $this->putJson("/api/v1/admin/contact-requests/{$contact->id}", ['status' => 'visit', 'note' => 'Visite samedi 10 h'])
        ->assertOk()->assertJsonPath('data.status', 'visit');

    expect($contact->fresh()->handled_at)->not->toBeNull();
    $this->getJson('/api/v1/admin/contact-requests')->assertJsonPath('data.items.0.note', 'Visite samedi 10 h');
    $this->getJson('/api/v1/admin/contact-requests?status=closed')->assertJsonCount(0, 'data.items');
});

it('relie le robot Telegram et prévient l’équipe à chaque demande', function () {
    Http::fake([
        'api.telegram.org/*/getUpdates' => Http::response(['ok' => true, 'result' => [['message' => ['chat' => ['id' => 424242]]]]]),
        'api.telegram.org/*/sendMessage' => Http::response(['ok' => true]),
    ]);
    Sanctum::actingAs(teamMember());

    $this->putJson('/api/v1/admin/notifications', ['telegram_token' => 'pas-une-cle'])->assertStatus(422);
    $this->putJson('/api/v1/admin/notifications', ['telegram_token' => '123456789:AAEabcdefghijklmnopqrstuvwxyz012345'])
        ->assertOk()->assertJsonPath('data.telegram_configured', true)->assertJsonPath('data.telegram_linked', false);
    $this->postJson('/api/v1/admin/notifications/test')->assertOk()->assertJsonPath('data.telegram_linked', true);

    // La clé n'est jamais renvoyée au navigateur.
    expect($this->getJson('/api/v1/admin/notifications')->json('data'))->not->toHaveKey('telegram_token');

    $this->postJson('/api/v1/contact-requests', ['name' => 'Aïcha', 'phone' => '+237655000000'])->assertCreated();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessage')
        && ($request['chat_id'] ?? null) === '424242'
        && str_contains((string) ($request['text'] ?? ''), 'Aïcha'));
});

it('gère les fiches propriétaires et les relie aux annonces de l’équipe seulement', function () {
    $admin = teamMember();
    Sanctum::actingAs($admin);

    $ownerId = $this->postJson('/api/v1/admin/owner-contacts', ['name' => 'M. Ekwalla', 'phone' => '+237699112233', 'notes' => 'Préfère les appels le soir'])
        ->assertCreated()->json('data.id');
    $listing = Listing::factory()->create(['owner_id' => $admin->id]);
    $this->putJson("/api/v1/listings/{$listing->id}", ['owner_contact_id' => $ownerId])->assertOk();

    $this->getJson("/api/v1/listings/{$listing->id}")->assertJsonPath('data.owner_contact.name', 'M. Ekwalla');
    $this->getJson('/api/v1/admin/owner-contacts?q=ekwa')->assertJsonPath('data.items.0.listings_count', 1);

    // Un propriétaire ordinaire ne peut pas rattacher de fiche.
    $owner = User::factory()->create(['role' => 'owner']);
    $own = Listing::factory()->create(['owner_id' => $owner->id, 'status' => ListingStatus::Draft]);
    Sanctum::actingAs($owner);
    $this->putJson("/api/v1/listings/{$own->id}", ['owner_contact_id' => $ownerId])->assertOk();
    expect($own->fresh()->owner_contact_id)->toBeNull();

    Sanctum::actingAs($admin);
    $this->deleteJson("/api/v1/admin/owner-contacts/{$ownerId}")->assertOk();
    expect($listing->fresh()->owner_contact_id)->toBeNull()
        ->and(OwnerContact::count())->toBe(0);
});

it('donne les vues et contacts de chaque annonce à l’équipe', function () {
    $listing = Listing::factory()->create();
    foreach (['v1', 'v2', 'v2'] as $visitor) {
        SiteEvent::create(['type' => 'view', 'day' => now('Africa/Douala')->toDateString(), 'visitor' => "visiteur-{$visitor}", 'path' => "/annonce/{$listing->id}"]);
    }
    SiteEvent::create(['type' => 'click', 'kind' => 'whatsapp', 'day' => now('Africa/Douala')->toDateString(), 'visitor' => 'visiteur-v1', 'path' => "/annonce/{$listing->id}"]);
    Sanctum::actingAs(teamMember());

    $this->getJson("/api/v1/admin/listing-stats?ids={$listing->id}")
        ->assertOk()
        ->assertJsonPath("data.items.{$listing->id}.views_7d", 2)
        ->assertJsonPath("data.items.{$listing->id}.whatsapp_30d", 1);

    $this->getJson("/api/v1/listings/{$listing->id}")->assertJsonPath('data.views_7d', 2);
});
