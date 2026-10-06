<?php

namespace App\Services\Leases;

use App\Models\Lease;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Étape 5, Lot 5B — Tome II §3.5 (contenu du bail) + §7.2 (mentions
 * réutilisées pour décrire le bien, par cohérence).
 *
 * Correctif Lot 5C : les champs Listing utilisaient des noms anglais
 * devinés (city/neighborhood/landmark) au Lot 5B — les vrais noms,
 * confirmés par les tests passants du dépôt réel, sont `ville`,
 * `quartier`, `repere` (français, non traduits contrairement à
 * `usage_class`). Voir conventions-and-learnings.md.
 */
class LeasePdfService
{
    public function generate(Lease $lease): string
    {
        $pdf = Pdf::loadView('pdf.lease', $this->buildPdfData($lease));

        $path = "leases/lease-{$lease->id}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }

    /**
     * Toutes les données du contrat rassemblées ici — si un nom de champ
     * Listing/User diffère de ce qui est supposé, un seul endroit à
     * corriger plutôt que de fouiller le template Blade. Les champs
     * Listing non confirmés dégradent silencieusement à null (jamais de
     * crash).
     */
    public function buildPdfData(Lease $lease): array
    {
        $listing = $lease->listing;
        $tenant = $lease->tenant;
        $landlord = $lease->landlord;

        return [
            'lease' => $lease,
            'tenant_name' => $tenant->name,
            'tenant_phone' => $tenant->phone,
            'landlord_name' => $landlord->name,
            'landlord_phone' => $landlord->phone,
            'listing_title' => $listing->title ?? null,
            'listing_city' => $listing->ville ?? null,
            'listing_neighborhood' => $listing->quartier ?? null,
            'listing_landmark' => $listing->repere ?? null,
            'listing_property_type' => $listing->property_type ?? null,
            'monthly_rent' => $lease->monthly_rent,
            'monthly_charges' => $lease->monthly_charges,
            'deposit_amount' => $lease->deposit_amount,
            'starts_at' => $lease->starts_at,
            'ends_at' => $lease->ends_at,
            'duration_months' => $lease->duration_months,
            'tenant_notice_days' => $lease->tenant_notice_days,
            'landlord_notice_days' => $lease->landlord_notice_days,
            'signed_at' => $lease->signed_at,
        ];
    }
}
