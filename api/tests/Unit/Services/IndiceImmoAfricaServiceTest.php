<?php

use App\Enums\InspectionCategory;
use App\Models\InspectionCriterion;
use App\Models\Listing;
use App\Models\ListingEvaluation;
use App\Models\User;
use App\Services\Inspection\IndiceImmoAfricaService;
use Database\Seeders\InspectionCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(InspectionCriteriaSeeder::class);
});

function freshEvaluation(): ListingEvaluation
{
    $listing = Listing::factory()->create();
    $inspector = User::factory()->create(['role' => 'admin']);

    return ListingEvaluation::create([
        'listing_id' => $listing->id,
        'inspector_id' => $inspector->id,
        'category_scores' => [],
        'inspected_at' => now(),
    ]);
}

it('la somme des poids des 6 catégories fait exactement 100', function () {
    expect(InspectionCategory::totalWeight())->toBe(100.0);
});

it('seede exactement 47 critères répartis 9/8/10/10/5/5', function () {
    expect(InspectionCriterion::count())->toBe(47);
    expect(InspectionCriterion::where('category', 'emplacement_quartier')->count())->toBe(9);
    expect(InspectionCriterion::where('category', 'securite_surveillance')->count())->toBe(8);
    expect(InspectionCriterion::where('category', 'etat_batiment')->count())->toBe(10);
    expect(InspectionCriterion::where('category', 'equipements_services')->count())->toBe(10);
    expect(InspectionCriterion::where('category', 'environnement_cadre_vie')->count())->toBe(5);
    expect(InspectionCriterion::where('category', 'accessibilite_transport')->count())->toBe(5);
});

it('le seeder est idempotent (relancé deux fois, toujours 47 lignes)', function () {
    $this->seed(InspectionCriteriaSeeder::class);
    expect(InspectionCriterion::count())->toBe(47);
});

it('calcule un indice de 80.0 quand toutes les notes valent 4/5', function () {
    $evaluation = freshEvaluation();
    $scores = InspectionCriterion::pluck('id')->mapWithKeys(fn ($id) => [$id => 4])->all();

    $evaluation = app(IndiceImmoAfricaService::class)->recordScores($evaluation, $scores);

    expect((float) $evaluation->final_index)->toBe(80.0);
    expect((float) $evaluation->listing->indice_immoafrica)->toBe(80.0);
});

it('calcule 50.0 sur un cas vérifiable à la main (3 catégories à 100%, 3 à 0%)', function () {
    // Emplacement (20%) + État bâtiment (20%) + Environnement (10%) à 5/5 ;
    // Sécurité (18%) + Équipements (22%) + Accessibilité (10%) à 0/5.
    // Attendu : 20 + 20 + 10 + 0 + 0 + 0 = 50.0 (docs/decisions/0011).
    $evaluation = freshEvaluation();
    $fullCategories = ['emplacement_quartier', 'etat_batiment', 'environnement_cadre_vie'];

    $scores = InspectionCriterion::all()
        ->mapWithKeys(fn (InspectionCriterion $c) => [
            $c->id => in_array($c->category->value, $fullCategories, true) ? 5 : 0,
        ])
        ->all();

    $evaluation = app(IndiceImmoAfricaService::class)->recordScores($evaluation, $scores);

    expect((float) $evaluation->final_index)->toBe(50.0);

    // ksort + floatval : la formule et le cache sont corrects, mais
    // l'ordre des clés (dicté par InspectionCategory::cases(), pas par
    // l'ordre de déclaration ici) et le typage int/JSON n'ont aucun
    // impact fonctionnel. On normalise plutôt que de coupler le test à
    // un ordre d'énumération accidentel.
    $weightedScores = array_map('floatval', $evaluation->weighted_scores);
    ksort($weightedScores);

    $expected = [
        'accessibilite_transport' => 0.0,
        'emplacement_quartier' => 20.0,
        'environnement_cadre_vie' => 10.0,
        'equipements_services' => 0.0,
        'etat_batiment' => 20.0,
        'securite_surveillance' => 0.0,
    ];
    ksort($expected);

    expect($weightedScores)->toBe($expected);
});

it('refreshAndPersist recalcule sans dupliquer les notes déjà enregistrées', function () {
    $evaluation = freshEvaluation();
    $service = app(IndiceImmoAfricaService::class);

    $scores = InspectionCriterion::pluck('id')->mapWithKeys(fn ($id) => [$id => 2])->all();
    $service->recordScores($evaluation, $scores);

    // Deuxième passe avec des notes différentes : doit mettre à jour, pas empiler.
    $updatedScores = InspectionCriterion::pluck('id')->mapWithKeys(fn ($id) => [$id => 5])->all();
    $evaluation = $service->recordScores($evaluation, $updatedScores);

    expect($evaluation->scores()->count())->toBe(47);
    expect((float) $evaluation->final_index)->toBe(100.0);
});
