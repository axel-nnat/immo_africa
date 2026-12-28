<?php

use App\Models\Listing;
use App\Models\User;
use App\Services\Applications\ApplicationFees;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('local'));

/** @return array<string, UploadedFile> */
function applicationFiles(string $idName = 'cni.pdf'): array
{
    return [
        'id_document' => UploadedFile::fake()->create($idName, 200, 'application/pdf'),
        'income_proof' => UploadedFile::fake()->create('paie.pdf', 200, 'application/pdf'),
    ];
}

it('refuses a long-stay application when the listing is not priced monthly', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'event',
        'price_period' => 'day', // court séjour — pas "month"
    ]);

    $response = $this->actingAs($seeker)->post('/api/v1/applications', [
        'listing_id' => $listing->id,
        'is_diaspora' => false,
        'documents' => applicationFiles(),
    ], ['Accept' => 'application/json']);

    $response->assertStatus(422)
        ->assertJsonPath('error.code', 'INVALID_LISTING_PRICE_PERIOD');
});

it('accepts a long-stay application on a monthly-priced listing', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $response = $this->actingAs($seeker)->post('/api/v1/applications', [
        'listing_id' => $listing->id,
        'is_diaspora' => false,
        'documents' => applicationFiles(),
    ], ['Accept' => 'application/json']);

    $response->assertStatus(201)
        ->assertJsonPath('data.status', 'draft');
});

it('pins the dossier fee to the Tome II §7.3 figure (2 000 FCFA, not the 300 FCFA proposed in the 2026-09-25 audit)', function () {
    expect(ApplicationFees::DOSSIER_FEE_TOTAL_FCFA)->toBe(2000)
        ->and(ApplicationFees::DOSSIER_FEE_SPLIT_RATIO)->toBe(0.5);
});
