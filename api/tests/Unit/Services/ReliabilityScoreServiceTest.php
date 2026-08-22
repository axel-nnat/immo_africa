<?php

use App\Models\User;
use App\Services\Reliability\ReliabilityScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new ReliabilityScoreService;
});

/**
 * Insère un avis reçu par $reviewee avec le schéma réel de `reviews` :
 * reviewer_id, reviewee_id, reviewable_type/reviewable_id (morph vers
 * Application ou Booking — valeurs arbitraires ici, aucune contrainte FK
 * réelle sur un morph), rating, comment nullable.
 */
function insertReviewReceivedBy(User $reviewee, int $rating): void
{
    DB::table('reviews')->insert([
        'reviewer_id' => User::factory()->create()->id,
        'reviewee_id' => $reviewee->id,
        'reviewable_type' => 'App\\Models\\Application',
        'reviewable_id' => 1,
        'rating' => $rating,
        'comment' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('accorde 20 points (sans litige) à un utilisateur sans aucune vérification', function () {
    $user = User::factory()->create([
        'role' => 'seeker',
        'phone_verified_at' => null,
        'cni_verified_at' => null,
        'email_verified_at' => null,
        'last_dispute_at' => null,
    ]);

    expect($this->service->calculate($user))->toBe(20);
});

it('accorde +20 pour le téléphone confirmé', function () {
    $user = User::factory()->create([
        'role' => 'seeker',
        'phone_verified_at' => now(),
        'cni_verified_at' => null,
        'email_verified_at' => null,
        'last_dispute_at' => null,
    ]);

    expect($this->service->calculate($user))->toBe(40); // 20 (téléphone) + 20 (sans litige)
});

it('accorde +30 pour la CNI vérifiée', function () {
    $user = User::factory()->create([
        'role' => 'seeker',
        'cni_verified_at' => now(),
        'phone_verified_at' => null,
        'email_verified_at' => null,
        'last_dispute_at' => null,
    ]);

    expect($this->service->calculate($user))->toBe(50); // 30 (cni) + 20 (sans litige)
});

it("accorde +10 pour l'email confirmé", function () {
    $user = User::factory()->create([
        'role' => 'seeker',
        'email_verified_at' => now(),
        'phone_verified_at' => null,
        'cni_verified_at' => null,
        'last_dispute_at' => null,
    ]);

    expect($this->service->calculate($user))->toBe(30); // 10 (email) + 20 (sans litige)
});

it('retire les 20 points "sans litige" si un litige date de moins de 6 mois', function () {
    $user = User::factory()->create([
        'role' => 'seeker',
        'last_dispute_at' => now()->subMonths(2),
    ]);

    expect($this->service->breakdown($user)['no_dispute_history'])->toBe(0);
});

it('restitue les 20 points "sans litige" si le dernier litige date de plus de 6 mois', function () {
    $user = User::factory()->create([
        'role' => 'seeker',
        'last_dispute_at' => now()->subMonths(7),
    ]);

    expect($this->service->breakdown($user)['no_dispute_history'])->toBe(20);
});

it('accorde 1 point par avis si la moyenne est >= 4/5', function () {
    $user = User::factory()->create(['role' => 'seeker', 'last_dispute_at' => null]);

    foreach ([4, 4, 4, 5] as $rating) {
        insertReviewReceivedBy($user, $rating);
    }

    // moyenne 4.25 -> >= 4 -> 4 avis = 4 points
    expect($this->service->breakdown($user)['positive_reviews'])->toBe(4);
});

it("n'accorde rien pour des avis si la moyenne est < 4/5, même nombreux", function () {
    $user = User::factory()->create(['role' => 'seeker']);

    foreach ([2, 3, 3] as $rating) {
        insertReviewReceivedBy($user, $rating);
    }

    expect($this->service->breakdown($user)['positive_reviews'])->toBe(0);
});

it("n'accorde rien pour les avis d'un utilisateur sans aucun avis", function () {
    $user = User::factory()->create(['role' => 'seeker']);

    expect($this->service->breakdown($user)['positive_reviews'])->toBe(0);
});

it('accorde +20 pour le titre foncier, réservé aux propriétaires', function () {
    $owner = User::factory()->create(['role' => 'owner', 'land_title_verified_at' => now()]);
    $seeker = User::factory()->create(['role' => 'seeker', 'land_title_verified_at' => now()]);

    expect($this->service->breakdown($owner)['land_title_attached'])->toBe(20)
        ->and($this->service->breakdown($seeker)['land_title_attached'])->toBe(0);
});

it('cumule tous les critères pour un propriétaire au dossier complet', function () {
    $owner = User::factory()->create([
        'role' => 'owner',
        'phone_verified_at' => now(),
        'cni_verified_at' => now(),
        'email_verified_at' => now(),
        'land_title_verified_at' => now(),
        'last_dispute_at' => null,
    ]);

    expect($this->service->calculate($owner))->toBe(30 + 20 + 10 + 20 + 20); // 100
});

it('persiste le score calculé dans la colonne de cache reliability_score', function () {
    $user = User::factory()->create(['role' => 'seeker', 'phone_verified_at' => now(), 'last_dispute_at' => null]);

    $score = $this->service->refreshAndPersist($user);

    expect($score)->toBe(40)
        ->and($user->fresh()->reliability_score)->toBe(40);
});
