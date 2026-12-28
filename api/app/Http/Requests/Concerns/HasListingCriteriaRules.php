<?php

namespace App\Http\Requests\Concerns;

use App\Enums\PricePeriod;
use App\Enums\PropertyType;
use App\Enums\UsageClass;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Étape 3. Règles communes aux critères de recherche d'un bien —
 * partagées entre /search (Lot 3A, usage_class optionnelle, Décision
 * 0019) et les alertes sauvegardées (Lot 3B, usage_class obligatoire,
 * Décision 0022). N'inclut jamais tri/pagination : ce ne sont pas des
 * critères de correspondance, seulement des critères de recherche
 * ponctuelle qui n'ont pas de sens pour une alerte durable.
 */
trait HasListingCriteriaRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function listingCriteriaRules(bool $usageClassRequired): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],

            'usage_class' => [$usageClassRequired ? 'required' : 'nullable', new Enum(UsageClass::class)],
            'property_type' => ['nullable', 'string', Rule::in(
                array_map(fn (PropertyType $type) => $type->value, PropertyType::cases())
            )],
            'price_period' => ['nullable', new Enum(PricePeriod::class)],

            'city' => ['nullable', 'string', 'max:100'],
            'neighborhood' => ['nullable', 'string', 'max:100'],

            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0', Rule::when(fn (Fluent $input): bool => filled($input->get('price_min')), 'gte:price_min')],
            'surface_min' => ['nullable', 'numeric', 'min:0'],
            'surface_max' => ['nullable', 'numeric', 'min:0', Rule::when(fn (Fluent $input): bool => filled($input->get('surface_min')), 'gte:surface_min')],

            'amenities' => ['nullable', 'array', 'max:10'],
            'amenities.*' => ['string', 'max:50'],

            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ];
    }

    /**
     * Clés qui composent le JSON `saved_searches.criteria` — à l'exclusion
     * de tout champ propre au modèle SavedSearch lui-même (name,
     * is_active). Utilisé par SavedSearchController pour extraire
     * uniquement les critères depuis le payload validé.
     *
     * @return list<string>
     */
    public static function listingCriteriaKeys(): array
    {
        return [
            'q', 'usage_class', 'property_type', 'price_period',
            'city', 'neighborhood', 'price_min', 'price_max',
            'surface_min', 'surface_max', 'amenities',
            'lat', 'lng', 'radius_km',
        ];
    }

    /**
     * Variante "sometimes" des mêmes règles — pour une mise à jour
     * partielle (UpdateSavedSearchRequest) : un champ n'est validé que
     * s'il est réellement présent dans le payload, et son absence ne
     * touche pas la valeur déjà enregistrée. usage_class y reste
     * nullable-si-présent (jamais forcée), contrairement à la création.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function sometimesListingCriteriaRules(): array
    {
        return array_map(
            static fn (array $fieldRules): array => ['sometimes', ...$fieldRules],
            $this->listingCriteriaRules(usageClassRequired: false),
        );
    }
}
