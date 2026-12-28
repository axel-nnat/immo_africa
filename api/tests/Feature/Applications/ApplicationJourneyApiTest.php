<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->owner = User::factory()->create(['role' => 'owner', 'name' => 'Mireille Ndongo']);
    $this->seeker = User::factory()->create(['role' => 'seeker', 'name' => 'Aline Tchoua']);
    $this->listing = Listing::factory()->create([
        'owner_id' => $this->owner->id, 'usage_class' => 'residential', 'price_period' => 'month',
    ]);
});

function fileApplication(User $seeker, Listing $listing, array $overrides = [], string $idName = 'cni.pdf'): TestResponse
{
    return test()->actingAs($seeker)->post('/api/v1/applications', [
        'listing_id' => $listing->id,
        'is_diaspora' => '0',
        'desired_start_date' => now()->addMonth()->toDateString(),
        'lease_duration_months' => '12',
        'security_deposit_months' => '2',
        'documents' => [
            'id_document' => UploadedFile::fake()->create($idName, 200, 'application/pdf'),
            'income_proof' => UploadedFile::fake()->create('paie.pdf', 200, 'application/pdf'),
        ],
        ...$overrides,
    ], ['Accept' => 'application/json']);
}

function forwardedApplication(User $seeker, Listing $listing): Application
{
    return Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::ForwardedToOwner,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'applications/secret.pdf', 'income_proof' => 'applications/paie.pdf'],
        'guarantor_info' => ['full_name' => 'Garant Confidentiel', 'phone' => '+237611111111'],
        'desired_start_date' => '2027-02-01',
    ]);
}

it('stores the documents privately and forwards a complete application', function () {
    $id = fileApplication($this->seeker, $this->listing)->assertCreated()->json('data.id');

    $documents = Application::findOrFail($id)->documents;
    expect($documents)->toHaveKeys(['id_document', 'income_proof']);
    Storage::disk('local')->assertExists(array_values($documents));

    $this->actingAs($this->seeker)->postJson("/api/v1/applications/{$id}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'forwarded_to_owner')
        ->assertJsonPath('data.listing.title', $this->listing->title)
        ->assertJsonPath('data.desired_start_date', now()->addMonth()->toDateString());
});

it('refuses text in place of the documents', function () {
    fileApplication($this->seeker, $this->listing, ['documents' => ['id_document' => 'x', 'income_proof' => 'y']])
        ->assertUnprocessable();

    expect(Application::count())->toBe(0);
});

it('keeps nothing when the antivirus refuses a document', function () {
    fileApplication($this->seeker, $this->listing, idName: 'infected.pdf')
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'INFECTED_DOCUMENT');

    expect(Application::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('requires a guarantor from abroad before accepting the application', function () {
    fileApplication($this->seeker, $this->listing, ['is_diaspora' => '1'])->assertUnprocessable();

    fileApplication($this->seeker, $this->listing, [
        'is_diaspora' => '1',
        'guarantor_info' => ['full_name' => 'Marie Garant', 'phone' => '+237677000000'],
    ])->assertCreated();
});

it('refuses an application on a listing that is not published', function () {
    $this->listing->update(['status' => 'pending_moderation']);

    fileApplication($this->seeker, $this->listing)
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'LISTING_UNAVAILABLE');
});

it('replaces an unsent draft but refuses a second active application', function () {
    $first = fileApplication($this->seeker, $this->listing)->json('data.id');
    $second = fileApplication($this->seeker, $this->listing)->assertCreated()->json('data.id');

    expect(Application::pluck('id')->all())->toBe([$second])->not->toContain($first)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(2);

    $this->actingAs($this->seeker)->postJson("/api/v1/applications/{$second}/submit")->assertOk();
    fileApplication($this->seeker, $this->listing)
        ->assertConflict()
        ->assertJsonPath('error.code', 'ALREADY_APPLIED');
    expect(Storage::disk('local')->allFiles())->toHaveCount(2);

    $this->actingAs($this->seeker)->postJson("/api/v1/applications/{$second}/withdraw")->assertOk();
    fileApplication($this->seeker, $this->listing)->assertCreated();
});

it('shows a publisher only the applications on their own listings, without private data', function (string $role) {
    $this->owner->forceFill(['role' => $role])->save();
    $own = forwardedApplication($this->seeker, $this->listing);
    forwardedApplication($this->seeker, Listing::factory()->create(['price_period' => 'month']));

    $response = $this->actingAs($this->owner)->getJson('/api/v1/applications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id)
        ->assertJsonPath('data.0.seeker.display_name', 'Aline T.')
        ->assertJsonPath('data.0.guarantor_provided', true);

    expect($response->json('data.0.seeker_reliability_score'))->toBeInt()
        ->and($response->getContent())
        ->not->toContain('secret.pdf')
        ->not->toContain('Confidentiel')
        ->not->toContain('Tchoua')
        ->not->toContain($this->seeker->phone);
})->with(['owner', 'agent']);

it('opens a conversation with visible numbers once the application is accepted', function () {
    $application = forwardedApplication($this->seeker, $this->listing);

    $this->actingAs($this->owner)
        ->postJson("/api/v1/applications/{$application->id}/decision", ['decision' => 'accepted', 'note' => 'Bienvenue'])
        ->assertOk()
        ->assertJsonPath('data.decision_note', 'Bienvenue');

    expect(Conversation::sole()->phone_numbers_revealed_at)->not->toBeNull();
    $this->actingAs($this->seeker)->getJson('/api/v1/applications')->assertJsonPath('data.0.decision_note', 'Bienvenue');
});

it('keeps numbers hidden when the application is rejected', function () {
    $application = forwardedApplication($this->seeker, $this->listing);

    $this->actingAs($this->owner)
        ->postJson("/api/v1/applications/{$application->id}/decision", ['decision' => 'rejected'])
        ->assertOk();

    expect(Conversation::count())->toBe(0);
});
