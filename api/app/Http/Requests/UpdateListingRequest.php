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
 * Mise à jour partielle d'annonce. La cohérence classe/type est revérifiée
 * même en update partiel : si `property_type` change sans `usage_class`
 * dans la même requête, on retombe sur la classe déjà enregistrée sur le
 * modèle (route model binding), jamais sur null.
 */
class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $listing instanceof Listing
            && $this->user() !== null
            && $this->user()->can('update', $listing);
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
        /** @var Listing|null $listing */
        $listing = $this->route('listing');

        $usageClassInput = $this->input('usage_class') ?? $listing?->usage_class?->value;

        return [
            'usage_class' => ['sometimes', Rule::enum(UsageClass::class)],
            'property_type' => [
                'sometimes',
                'string',
                new PropertyTypeMatchesUsageClass($usageClassInput),
            ],
            'price_period' => ['sometimes', Rule::enum(PricePeriod::class)],

            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],

            'price' => ['sometimes', 'integer', 'min:0'],
            'charges' => ['nullable', 'integer', 'min:0'],
            'deposit_amount' => ['nullable', 'integer', 'min:0'],
            'surface_m2' => ['nullable', 'numeric', 'min:0'],

            'city' => ['sometimes', 'string', 'max:255'],
            'neighborhood' => ['sometimes', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],

            'lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'lng' => ['sometimes', 'numeric', 'between:-180,180'],

            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:100'],
            ...ListingDetails::rules(),
            // Fiche propriétaire : réservée à l'équipe (ignorée pour les autres comptes dans prepareForValidation).
            'owner_contact_id' => ['nullable', 'integer', 'exists:owner_contacts,id'],
        ];
    }
}
