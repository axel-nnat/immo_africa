<?php

use App\Enums\ApplicationStatus;
use App\Http\Resources\ApplicationOwnerResource;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('never exposes documents or guarantor_info in the owner-facing resource', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::ForwardedToOwner,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'docs/cni-secret.pdf', 'income_proof' => 'docs/paie-secret.pdf'],
        'guarantor_info' => ['full_name' => 'Confidentiel', 'phone' => '+237699999999'],
    ]);

    $payload = (new ApplicationOwnerResource($application))->response()->getData(true);
    $json = json_encode($payload);

    expect($payload)
        ->not->toHaveKey('documents')
        ->and($payload)->not->toHaveKey('guarantor_info')
        ->and($json)->not->toContain('docs/cni-secret.pdf')
        ->and($json)->not->toContain('docs/paie-secret.pdf')
        ->and($json)->not->toContain('Confidentiel')
        ->and($json)->not->toContain('+237699999999')
        ->and($payload)->toHaveKey('documents_complete')
        ->and($payload)->toHaveKey('guarantor_provided');
});

it('gives the applicant full access to their own documents and guarantor info', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'docs/cni.pdf', 'income_proof' => 'docs/paie.pdf'],
        'guarantor_info' => null,
    ]);

    $payload = (new ApplicationResource($application))->response()->getData(true);

    expect($payload['documents']['id_document'])->toBe('docs/cni.pdf');
});
