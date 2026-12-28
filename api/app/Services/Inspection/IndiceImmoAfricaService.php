<?php

namespace App\Services\Inspection;

use App\Enums\InspectionCategory;
use App\Models\Listing;
use App\Models\ListingEvaluation;
use App\Models\ListingEvaluationScore;
use Illuminate\Support\Facades\DB;

/**
 * Tome II 2.2-2.3 : chaque critère noté 0-5, moyenne pondérée des 6
 * catégories = Indice ImmoAfrica /100. Service isolé et testé, jamais une
 * méthode noyée dans un contrôleur — exigence rappelée explicitement dans
 * le commentaire d'origine de ListingEvaluation.php (même principe que
 * ReliabilityScoreService, Étape 1).
 *
 * `listing_evaluation_scores` (une ligne par critère) est la source de
 * vérité. `category_scores` / `weighted_scores` / `final_index` (sur
 * listing_evaluations) et `indice_immoafrica` (sur listings) sont des
 * caches recalculés ici (docs/decisions/0011, 0013).
 *
 * Formule (docs/decisions/0011) :
 *   score_catégorie (%) = Σ notes de la catégorie / (nb_critères × 5) × 100
 *   contribution_catégorie = poids_catégorie × score_catégorie / 100
 *   Indice ImmoAfrica = Σ contributions des 6 catégories
 */
class IndiceImmoAfricaService
{
    /**
     * @param  array<int, int>  $scoresByCriterionId  inspection_criterion_id => note (0-5)
     */
    public function recordScores(ListingEvaluation $evaluation, array $scoresByCriterionId): ListingEvaluation
    {
        DB::transaction(function () use ($evaluation, $scoresByCriterionId) {
            foreach ($scoresByCriterionId as $criterionId => $score) {
                ListingEvaluationScore::updateOrCreate(
                    ['listing_evaluation_id' => $evaluation->id, 'inspection_criterion_id' => $criterionId],
                    ['score' => $score],
                );
            }
        });

        return $this->refreshAndPersist($evaluation);
    }

    public function refreshAndPersist(ListingEvaluation $evaluation): ListingEvaluation
    {
        $scoresByCategory = ListingEvaluationScore::where('listing_evaluation_id', $evaluation->id)
            ->with('criterion')
            ->get()
            ->groupBy(fn (ListingEvaluationScore $score) => $score->criterion->category->value);

        $categoryScores = [];
        $weightedScores = [];

        foreach (InspectionCategory::cases() as $category) {
            $entries = $scoresByCategory->get($category->value, collect());
            $count = $entries->count();

            $categoryPercent = $count > 0
                ? round(($entries->sum('score') / ($count * 5)) * 100, 2)
                : 0.0;

            $categoryScores[$category->value] = $categoryPercent;
            $weightedScores[$category->value] = round($categoryPercent * $category->weight() / 100, 2);
        }

        $finalIndex = round(array_sum($weightedScores), 2);

        $evaluation->forceFill([
            'category_scores' => $categoryScores,
            'weighted_scores' => $weightedScores,
            'final_index' => $finalIndex,
        ])->save();

        // Cache dénormalisé sur listings — affiché/indexé sans jointure
        // (Tome III 1.8 : l'indice est traité au même titre que le prix
        // ou la ville par Meilisearch, Étape 3).
        // Enregistré par le modèle, pour que la recherche soit réindexée.
        Listing::query()->findOrFail($evaluation->listing_id)
            ->forceFill(['indice_immoafrica' => $finalIndex])->save();

        return $evaluation->refresh();
    }
}
