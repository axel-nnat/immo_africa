<?php

namespace App\Http\Requests\SavedSearches;

use App\Http\Requests\Concerns\HasListingCriteriaRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT /api/v1/saved-searches/{savedSearch} (Étape 3, Lot 3B). Mise à jour
 * PARTIELLE, volontairement : renommer une alerte ou la mettre en pause
 * (is_active) sont des actions courantes qui n'ont aucune raison
 * d'exiger de resoumettre l'intégralité des critères de recherche à
 * chaque fois. Tout champ de critère fourni remplace sa valeur existante
 * dans le JSON criteria ; tout champ absent reste inchangé (fusion, pas
 * un écrasement complet) — cf. SavedSearchController::update() et
 * docs/decisions/0022.
 *
 * L'autorisation (propriétaire uniquement) est vérifiée par
 * SavedSearchPolicy::update(), pas ici.
 */
class UpdateSavedSearchRequest extends FormRequest
{
    use HasListingCriteriaRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->sometimesListingCriteriaRules(),
        ];
    }
}
