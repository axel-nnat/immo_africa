<?php

namespace App\Http\Requests;

use App\Enums\PricePeriod;
use App\Enums\PropertyType;
use App\Enums\SearchSortOption;
use App\Enums\UsageClass;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * GET /api/v1/search (Étape 3, Lot 3A — Tome III 1.3). Endpoint public :
 * autorisé à tout le monde, y compris un visiteur anonyme (Tome III 2.1,
 * "Mode Découverte").
 *
 * usage_class est volontairement NULLABLE — docs/decisions/0019 : quand
 * absent, la réponse groupe par classe plutôt que de mélanger les trois
 * dans une même liste plate. Ne jamais le rendre required sans relire
 * cette décision d'abord.
 */
class SearchListingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],

            'usage_class' => ['nullable', new Enum(UsageClass::class)],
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

            'bedrooms_min' => ['nullable', 'integer', 'min:1', 'max:10'],
            'furnished' => ['nullable', 'boolean'],
            'has_tour' => ['nullable', 'boolean'],

            'amenities' => ['nullable', 'array', 'max:10'],
            'amenities.*' => ['string', 'max:50'],

            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.1', 'max:100'],

            'sort' => ['nullable', Rule::in(
                array_map(fn (SearchSortOption $option) => $option->value, SearchSortOption::cases())
            )],

            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'per_group' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * distance_asc n'a de sens qu'avec un point de référence : sans
     * lat/lng, Meilisearch ne peut construire aucun _geoPoint() de tri.
     */
    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator): void {
            $sort = $this->input('sort');
            $hasPoint = $this->filled('lat') && $this->filled('lng');

            if ($sort === SearchSortOption::DistanceAsc->value && ! $hasPoint) {
                $validator->errors()->add('sort', 'Le tri par distance nécessite lat et lng.');
            }
        });
    }
}
