<?php

use App\Models\Lease;
use App\Models\Listing;
use App\Models\User;
use App\Services\Leases\LeasePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders every mandatory mention from Tome II §3.5 and §3.7', function () {
    $landlord = User::factory()->create(['role' => 'owner', 'name' => 'Propriétaire Test']);
    $tenant = User::factory()->create(['role' => 'seeker', 'name' => 'Locataire Test']);
    $listing = Listing::factory()->create([
        'owner_id' => $landlord->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $lease = Lease::factory()->create([
        'listing_id' => $listing->id,
        'tenant_id' => $tenant->id,
        'landlord_id' => $landlord->id,
        'monthly_rent' => 185000,
        'monthly_charges' => 15000,
        'deposit_amount' => 370000,
        'duration_months' => 12,
        'tenant_notice_days' => 30,
        'landlord_notice_days' => 90,
    ]);

    $data = app(LeasePdfService::class)->buildPdfData($lease);
    $html = view('pdf.lease', $data)->render();

    expect($html)
        // Identité des parties
        ->toContain('Propriétaire Test')
        ->toContain('Locataire Test')
        // Loyer et périodicité
        ->toContain('185 000')
        ->toContain('/ mois')
        // Charges locatives
        ->toContain('15 000')
        // Dépôt de garantie
        ->toContain('370 000')
        ->toContain('séquestre')
        // Durée d'un an renouvelable
        ->toContain('12 mois')
        ->toContain('renouvelable')
        // Préavis de résiliation
        ->toContain('30 jours')
        ->toContain('90 jours')
        // Conditions de restitution de la caution
        ->toContain('7 jours')
        ->toContain('médiation')
        // Loi applicable + posture d'intermédiaire (Tome I §7.2/§1.7)
        ->toContain('77/016')
        ->toContain('intermédiaire de confiance');
});

it('shows no separate charges line when the lease has none', function () {
    $landlord = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->create([
        'owner_id' => $landlord->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $lease = Lease::factory()->create([
        'listing_id' => $listing->id,
        'tenant_id' => $tenant->id,
        'landlord_id' => $landlord->id,
        'monthly_charges' => null,
    ]);

    $data = app(LeasePdfService::class)->buildPdfData($lease);
    $html = view('pdf.lease', $data)->render();

    expect($html)->toContain('Aucune charge séparée');
});
