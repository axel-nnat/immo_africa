<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Détails d'un bien que les locataires demandent toujours au Cameroun :
 * chambres, douches, meublé, avance, compteur d'électricité, eau, etc.
 * Rangés dans listings.details (json) ; tous facultatifs.
 */
final class ListingDetails
{
    public const ELECTRICITY = ['prepaid_own', 'own_meter', 'shared', 'included'];

    public const WATER = ['cde', 'forage', 'cde_forage', 'none'];

    public const ROAD = ['paved', 'unpaved'];

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'details' => ['nullable', 'array'],
            'details.bedrooms' => ['nullable', 'integer', 'between:0,20'],
            'details.bathrooms' => ['nullable', 'integer', 'between:0,20'],
            'details.furnished' => ['nullable', 'boolean'],
            'details.floor' => ['nullable', 'integer', 'between:0,50'],
            'details.advance_months' => ['nullable', 'integer', 'between:0,24'],
            'details.electricity' => ['nullable', 'in:'.implode(',', self::ELECTRICITY)],
            'details.water' => ['nullable', 'in:'.implode(',', self::WATER)],
            'details.generator' => ['nullable', 'boolean'],
            'details.guard' => ['nullable', 'boolean'],
            'details.parking' => ['nullable', 'boolean'],
            'details.road' => ['nullable', 'in:'.implode(',', self::ROAD)],
            'available_from' => ['nullable', 'date'],
        ];
    }

    /**
     * Ne garde que les clés connues, au bon type ; retire les valeurs vides.
     *
     * @return array<string, int|bool|string>
     */
    public static function clean(mixed $details): array
    {
        if (! is_array($details)) {
            return [];
        }
        $clean = [];
        foreach (['bedrooms', 'bathrooms', 'floor', 'advance_months'] as $key) {
            if (isset($details[$key]) && is_numeric($details[$key])) {
                $clean[$key] = (int) $details[$key];
            }
        }
        foreach (['furnished', 'generator', 'guard', 'parking'] as $key) {
            if (array_key_exists($key, $details) && $details[$key] !== null) {
                $clean[$key] = filter_var($details[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }
        foreach (['electricity' => self::ELECTRICITY, 'water' => self::WATER, 'road' => self::ROAD] as $key => $allowed) {
            if (isset($details[$key]) && in_array($details[$key], $allowed, true)) {
                $clean[$key] = $details[$key];
            }
        }

        return $clean;
    }
}
