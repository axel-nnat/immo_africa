<?php

namespace App\Http\Requests;

use App\Enums\PricePeriod;
use App\Enums\UsageClass;
use App\Models\Listing;
use App\Rules\PropertyTypeMatchesUsageClass;
use App\Support\ListingDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'annonce (Tome III 1.2). Tous les champs NOT NULL en base
 * (title, city, neighborhood, lat, lng — migration Étape 0) sont required
 * ici : il n'existe pas de "brouillon vide" au niveau DB, un draft est déjà
 * complet, seul le statut change ensuite (draft -> pending_moderation, via
 * ListingController::submit()).
 */
class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', Listing::class);
    }

    protected function prepareForValidation(): void
    {
        // Seule l'équipe rattache une annonce à une fiche propriétaire.
        if ($this->user()?->role !== 'admin') {
            $this->request->remove('owner_contact_id');
            $this->json()->remove('owner_contact_id');
        }
    }

    /**
     * Données validées, avec des détails nettoyés (clés connues, bons types).
     *
     * @return array<string, mixed>
     */
    public function listingData(): array
    {
        $data = $this->validated();
        if (array_key_exists('details', $data)) {
            $data['details'] = ListingDetails::clean($data['details']) ?: null;
        }

        return $data;
    }

    public function rules(): array
    {
        return [
            'usage_class' => ['required', Rule::enum(UsageClass::class)],
            'property_type' => [
                'required',
                'string',
                new PropertyTypeMatchesUsageClass($this->input('usage_class')),
            ],
            'price_period' => ['required', Rule::enum(PricePeriod::class)],

            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],

            'price' => ['required', 'integer', 'min:0'],
            'charges' => ['nullable', 'integer', 'min:0'],
            'deposit_amount' => ['nullable', 'integer', 'min:0'],
            'surface_m2' => ['nullable', 'numeric', 'min:0'],

            'city' => ['required', 'string', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],

            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],

            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:100'],
            ...ListingDetails::rules(),
            // Fiche propriétaire : réservée à l'équipe (ignorée pour les autres comptes dans prepareForValidation).
            'owner_contact_id' => ['nullable', 'integer', 'exists:owner_contacts,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required' => 'La position GPS est obligatoire (repère descriptif seul insuffisant à ce stade).',
            'lng.required' => 'La position GPS est obligatoire (repère descriptif seul insuffisant à ce stade).',
        ];
    }
}
