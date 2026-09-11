<?php

namespace App\Http\Requests\SavedSearches;

use App\Http\Requests\Concerns\HasListingCriteriaRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/saved-searches (Étape 3, Lot 3B — Tome III 1.3).
 * Authentifié (auth:sanctum) — le quota de 5 alertes actives est vérifié
 * par SavedSearchPolicy::create(), pas ici (la validation des champs et
 * l'autorisation restent deux responsabilités séparées, comme partout
 * ailleurs dans ce projet — cf. ListingPolicy).
 *
 * usage_class est REQUISE ici, à l'inverse de /search (Décision 0019) :
 * une alerte est un engagement de suivi dans la durée, pas une
 * exploration ponctuelle — l'utilisateur qui la crée sait déjà ce qu'il
 * veut suivre. Voir docs/decisions/0022.
 */
class StoreSavedSearchRequest extends FormRequest
{
    use HasListingCriteriaRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            ...$this->listingCriteriaRules(usageClassRequired: true),
        ];
    }
}
