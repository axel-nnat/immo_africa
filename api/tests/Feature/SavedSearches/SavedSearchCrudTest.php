<?php

use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function createSavedSearch(User $user, array $overrides = []): SavedSearch
{
    return $user->savedSearches()->create([
        'name' => 'Alerte de test',
        'criteria' => ['usage_class' => 'residential', 'city' => 'Douala'],
        'is_active' => true,
        ...$overrides,
    ]);
}

it('crée une alerte avec usage_class obligatoire', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/saved-searches', [
        'name' => 'Studio Bonamoussadi',
        'usage_class' => 'residential',
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
    ]);

    $response->assertStatus(201);
    $response->assertJsonPath('data.name', 'Studio Bonamoussadi');
    $response->assertJsonPath('data.criteria.usage_class', 'residential');
    $response->assertJsonPath('data.is_active', true);

    expect($user->savedSearches()->count())->toBe(1);
});

it('refuse la création sans usage_class (Décision 0022, à l\'inverse de /search)', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/saved-searches', [
        'name' => 'Sans classe',
        'city' => 'Douala',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('usage_class');
});

it('bloque la création au-delà de 5 alertes actives', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    for ($i = 0; $i < 5; $i++) {
        createSavedSearch($user, ['name' => "Alerte {$i}"]);
    }

    $response = $this->postJson('/api/v1/saved-searches', [
        'name' => 'Alerte de trop',
        'usage_class' => 'residential',
    ]);

    $response->assertStatus(403);
    expect($user->savedSearches()->count())->toBe(5);
});

it('libère un emplacement quand une alerte est mise en pause', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $toDeactivate = createSavedSearch($user, ['name' => 'À mettre en pause']);
    for ($i = 0; $i < 4; $i++) {
        createSavedSearch($user, ['name' => "Alerte {$i}"]);
    }

    // 5 actives -> la 6e est refusée.
    $this->postJson('/api/v1/saved-searches', ['name' => 'Refusée', 'usage_class' => 'residential'])
        ->assertStatus(403);

    $this->putJson("/api/v1/saved-searches/{$toDeactivate->id}", ['is_active' => false])
        ->assertOk();

    // 4 actives -> une nouvelle est maintenant acceptée.
    $this->postJson('/api/v1/saved-searches', ['name' => 'Acceptée', 'usage_class' => 'residential'])
        ->assertStatus(201);
});

it('ne liste que les alertes de l\'utilisateur connecté', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Sanctum::actingAs($user);

    createSavedSearch($user, ['name' => 'La mienne']);
    createSavedSearch($other, ['name' => 'Celle d\'un autre']);

    $response = $this->getJson('/api/v1/saved-searches');

    $response->assertOk();
    $names = collect($response->json('data'))->pluck('name');

    expect($names)->toContain('La mienne');
    expect($names)->not->toContain('Celle d\'un autre');
});

it('fusionne les critères sur update sans écraser ceux non fournis', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $savedSearch = createSavedSearch($user, [
        'criteria' => ['usage_class' => 'residential', 'city' => 'Douala', 'price_max' => 200000],
    ]);

    $response = $this->putJson("/api/v1/saved-searches/{$savedSearch->id}", [
        'city' => 'Yaoundé',
    ]);

    $response->assertOk();
    $response->assertJsonPath('data.criteria.city', 'Yaoundé');
    // usage_class et price_max, non fournis dans cette requête, restent intacts.
    $response->assertJsonPath('data.criteria.usage_class', 'residential');
    $response->assertJsonPath('data.criteria.price_max', 200000);
});

it('refuse la mise à jour de l\'alerte d\'un autre utilisateur', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $savedSearch = createSavedSearch($owner);

    Sanctum::actingAs($intruder);

    $response = $this->putJson("/api/v1/saved-searches/{$savedSearch->id}", ['name' => 'Piraté']);

    $response->assertStatus(404);
    expect($savedSearch->fresh()->name)->toBe('Alerte de test');
});

it('supprime une alerte', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $savedSearch = createSavedSearch($user);

    $response = $this->deleteJson("/api/v1/saved-searches/{$savedSearch->id}");

    $response->assertOk();
    expect(SavedSearch::find($savedSearch->id))->toBeNull();
});

it('refuse la suppression de l\'alerte d\'un autre utilisateur', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $savedSearch = createSavedSearch($owner);

    Sanctum::actingAs($intruder);

    $response = $this->deleteJson("/api/v1/saved-searches/{$savedSearch->id}");

    $response->assertStatus(404);
    expect(SavedSearch::find($savedSearch->id))->not->toBeNull();
});
