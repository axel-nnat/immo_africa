<?php

use App\Models\InspectionCriterion;
use App\Models\Listing;
use App\Models\User;
use Database\Seeders\InspectionCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(InspectionCriteriaSeeder::class);
});

function allCriteriaScoredAt(int $note): array
{
    return InspectionCriterion::pluck('id')->mapWithKeys(fn ($id) => [$id => $note])->all();
}

it('un admin peut soumettre une inspection complète et reçoit l\'indice calculé', function () {
    $listing = Listing::factory()->create();
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $response = $this->postJson("/api/v1/listings/{$listing->id}/inspection", [
        'scores' => allCriteriaScoredAt(4),
    ]);

    $response->assertCreated();
    $response->assertJsonPath('data.final_index', '80.00');
});

it('refuse une soumission avec un critère manquant', function () {
    $listing = Listing::factory()->create();
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $scores = allCriteriaScoredAt(3);
    array_shift($scores); // retire un critère

    $response = $this->postJson("/api/v1/listings/{$listing->id}/inspection", ['scores' => $scores]);

    $response->assertStatus(422);
});

it('refuse une note hors de l\'intervalle 0-5', function () {
    $listing = Listing::factory()->create();
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $scores = allCriteriaScoredAt(3);
    $firstKey = array_key_first($scores);
    $scores[$firstKey] = 9;

    $response = $this->postJson("/api/v1/listings/{$listing->id}/inspection", ['scores' => $scores]);

    $response->assertStatus(422);
});

it('refuse l\'inspection à un propriétaire (rôle non admin)', function () {
    $listing = Listing::factory()->create();
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

    $response = $this->postJson("/api/v1/listings/{$listing->id}/inspection", [
        'scores' => allCriteriaScoredAt(3),
    ]);

    $response->assertStatus(403);
});

it('accepte des points de vigilance optionnels au format attendu', function () {
    $listing = Listing::factory()->create();
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $response = $this->postJson("/api/v1/listings/{$listing->id}/inspection", [
        'scores' => allCriteriaScoredAt(3),
        'risk_flags' => [
            ['category' => 'securite', 'description' => 'Installation électrique à vérifier par un professionnel.'],
        ],
    ]);

    $response->assertCreated();
    $response->assertJsonPath('data.risk_flags.0.category', 'securite');
});

it('expose l\'inspection publiquement quand l\'annonce est publiée', function () {
    $listing = Listing::factory()->create(['status' => 'published']);
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    $this->postJson("/api/v1/listings/{$listing->id}/inspection", ['scores' => allCriteriaScoredAt(4)]);

    // Requête publique, sans authentification.
    $response = $this->getJson("/api/v1/listings/{$listing->id}/inspection");

    $response->assertOk();
    $response->assertJsonPath('data.final_index', '80.00');
});

it('cache l\'inspection d\'une annonce non publiée à un visiteur non authentifié', function () {
    $listing = Listing::factory()->create(['status' => 'draft']);
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    $this->postJson("/api/v1/listings/{$listing->id}/inspection", ['scores' => allCriteriaScoredAt(4)]);

    $response = $this->getJson("/api/v1/listings/{$listing->id}/inspection");

    $response->assertStatus(404);
});

it('laisse le propriétaire consulter l\'inspection de sa propre annonce non publiée', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create(['status' => 'pending_moderation']);

    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    $this->postJson("/api/v1/listings/{$listing->id}/inspection", ['scores' => allCriteriaScoredAt(4)]);

    Sanctum::actingAs($owner);
    $response = $this->getJson("/api/v1/listings/{$listing->id}/inspection");

    $response->assertOk();
});

it('renvoie 404 quand aucune inspection n\'existe encore pour une annonce publiée', function () {
    $listing = Listing::factory()->create(['status' => 'published']);

    $response = $this->getJson("/api/v1/listings/{$listing->id}/inspection");

    $response->assertStatus(404);
});
