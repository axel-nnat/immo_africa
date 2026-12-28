<?php

use App\Enums\DepositStatus;
use App\Enums\ListingStatus;
use App\Enums\RentEscrowStatus;
use App\Enums\RentPaymentStatus;
use App\Models\Application;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\RentReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    config(['cinetpay.api_key' => '', 'payments.installments.late_penalty_percent' => 2]);

    $this->owner = User::factory()->create(['role' => 'owner']);
    $this->tenant = User::factory()->create(['role' => 'seeker']);
    $this->listing = Listing::factory()->create([
        'owner_id' => $this->owner->id, 'usage_class' => 'residential', 'price_period' => 'month',
        'price' => 65000, 'charges' => 5000, 'status' => 'published',
    ]);
});

function acceptedApplication(Listing $listing, User $seeker): Application
{
    return Application::create([
        'listing_id' => $listing->id, 'seeker_id' => $seeker->id, 'status' => 'accepted', 'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
        'desired_start_date' => today(), 'lease_duration_months' => 12, 'security_deposit_months' => 2,
    ]);
}

function signedLease(): Lease
{
    $application = acceptedApplication(test()->listing, test()->tenant);
    $id = test()->actingAs(test()->tenant)->postJson("/api/v1/applications/{$application->id}/lease")
        ->assertCreated()->json('data.id');

    return Lease::findOrFail($id);
}

/** Ouvre un paiement simulé puis le confirme, comme le locataire à l'écran. */
function paySimulated(string $url, array $data = [], bool $accepted = true): TestResponse
{
    $payment = test()->actingAs(test()->tenant)->postJson($url, $data)->assertCreated()->assertJsonPath('simulated', true)->json('id');

    return test()->postJson("/api/v1/payments/{$payment}/simulated-answer", ['accepted' => $accepted])->assertOk();
}

function movedInLease(): Lease
{
    $lease = signedLease();
    paySimulated("/api/v1/leases/{$lease->id}/deposit-payment");
    paySimulated("/api/v1/rent-payments/{$lease->rentPayments()->first()->id}/pay", ['installments' => 1]);
    test()->actingAs(test()->owner)->postJson("/api/v1/leases/{$lease->id}/key-handover")->assertOk();

    return $lease->fresh();
}

it('lets only the accepted applicant sign, then takes the listing offline', function () {
    $application = acceptedApplication($this->listing, $this->tenant);

    $this->actingAs($this->owner)->postJson("/api/v1/applications/{$application->id}/lease")->assertForbidden();
    $this->actingAs($this->tenant)->postJson("/api/v1/applications/{$application->id}/lease")
        ->assertCreated()
        ->assertJsonPath('data.deposit_amount', 130000)
        ->assertJsonPath('data.landlord.phone', $this->owner->phone)
        ->assertJsonCount(12, 'data.rent_payments');

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Archived);
    $this->actingAs($this->owner)->postJson("/api/v1/listings/{$this->listing->id}/submit")->assertConflict();
});

it('never turns two accepted applications into two leases', function () {
    $other = User::factory()->create(['role' => 'seeker']);
    $second = acceptedApplication($this->listing, $other);
    signedLease();

    $this->actingAs($other)->postJson("/api/v1/applications/{$second->id}/lease")->assertConflict();
    expect(Lease::count())->toBe(1);
});

it('hides a lease from everyone but its two parties', function () {
    $lease = signedLease();
    $stranger = User::factory()->create(['role' => 'owner']);

    foreach (['', '/pdf', '/move-in-report', '/photos/move-out/0'] as $path) {
        $this->actingAs($stranger)->getJson("/api/v1/leases/{$lease->id}{$path}")->assertForbidden();
    }
    $this->getJson('/api/v1/leases')->assertOk()->assertJsonCount(0, 'data');
    $rent = $lease->rentPayments()->first();
    $this->postJson("/api/v1/rent-payments/{$rent->id}/pay", ['installments' => 1])->assertForbidden();
    $this->postJson("/api/v1/rent-payments/{$rent->id}/remind")->assertForbidden();
    $this->getJson("/api/v1/rent-payments/{$rent->id}/quittance")->assertForbidden();
    $this->postJson("/api/v1/leases/{$lease->id}/deposit-payment")->assertForbidden();
});

it('hands over the keys only once the deposit and the first rent are paid', function () {
    $lease = signedLease();
    $rent = $lease->rentPayments()->first();
    $handover = "/api/v1/leases/{$lease->id}/key-handover";

    paySimulated("/api/v1/leases/{$lease->id}/deposit-payment");
    $this->actingAs($this->owner)->postJson($handover)->assertConflict();

    paySimulated("/api/v1/rent-payments/{$rent->id}/pay", ['installments' => 2]);
    expect($rent->fresh()->status)->toBe(RentPaymentStatus::Due);
    $this->actingAs($this->owner)->postJson($handover)->assertConflict();

    paySimulated("/api/v1/rent-payments/{$rent->id}/pay", ['installments' => 2]);
    expect($rent->fresh()->status)->toBe(RentPaymentStatus::Paid)
        ->and($lease->fresh()->deposit_status)->toBe(DepositStatus::Held)
        ->and($lease->fresh()->first_rent_status)->toBe(RentEscrowStatus::Held);

    $this->actingAs($this->owner)->post($handover, [
        'photos' => [UploadedFile::fake()->image('salon.jpg', 1600, 900)], 'notes' => 'Peinture neuve',
    ])->assertOk()->assertJsonPath('data.first_rent_status', 'released');
    $this->postJson($handover)->assertConflict();

    $report = $this->actingAs($this->tenant)->get("/api/v1/leases/{$lease->id}/move-in-report")->assertOk();
    expect($report->headers->get('content-type'))->toBe('application/pdf');
});

it('changes nothing when the simulated payment is refused, and lets the tenant try again', function () {
    $lease = signedLease();

    paySimulated("/api/v1/leases/{$lease->id}/deposit-payment", accepted: false)->assertJsonPath('status', 'failed');
    expect($lease->fresh()->deposit_status)->toBe(DepositStatus::Pending);

    paySimulated("/api/v1/leases/{$lease->id}/deposit-payment")->assertJsonPath('status', 'succeeded');
    expect($lease->fresh()->deposit_status)->toBe(DepositStatus::Held);
    $this->postJson("/api/v1/leases/{$lease->id}/deposit-payment")->assertConflict();
});

it('refuses simulated payments in production, and on staging unless allowed', function () {
    $lease = signedLease();
    $url = "/api/v1/leases/{$lease->id}/deposit-payment";

    $rentUrl = "/api/v1/rent-payments/{$lease->rentPayments()->first()->id}/pay";

    config(['payments.simulated_on_staging' => true]);
    $this->app['env'] = 'staging';
    $payment = $this->actingAs($this->tenant)->postJson($url)->assertCreated()->json('id');

    config(['payments.simulated_on_staging' => false]);
    $this->postJson("/api/v1/payments/{$payment}/simulated-answer", ['accepted' => true])->assertNotFound();
    $this->postJson($rentUrl, ['installments' => 1])->assertConflict()->assertJsonPath('message', 'Le paiement en ligne n’est pas encore ouvert.');

    config(['payments.simulated_on_staging' => true]);
    $this->app['env'] = 'production';
    $this->postJson("/api/v1/payments/{$payment}/simulated-answer", ['accepted' => true])->assertNotFound();
    $this->postJson($rentUrl, ['installments' => 1])->assertConflict();
    expect($lease->fresh()->deposit_status)->toBe(DepositStatus::Pending);
});

it('rebuilds the contract and the receipts when the disk was wiped', function () {
    $lease = signedLease();
    $rent = $lease->rentPayments()->first();
    $this->actingAs($this->tenant)->getJson("/api/v1/rent-payments/{$rent->id}/quittance")->assertNotFound();
    paySimulated("/api/v1/rent-payments/{$rent->id}/pay", ['installments' => 1]);
    Storage::disk('local')->deleteDirectory('leases');
    Storage::disk('local')->deleteDirectory('quittances');

    $this->get("/api/v1/leases/{$lease->id}/pdf")->assertOk()->assertDownload("bail-{$lease->id}.pdf");
    $this->get("/api/v1/rent-payments/{$rent->id}/quittance")->assertOk()->assertDownload('quittance-mois-1.pdf');
});

it('sends at most one rent reminder a day', function () {
    Notification::fake();
    $lease = signedLease();
    [$due, $later] = $lease->rentPayments()->take(2)->get();

    $this->actingAs($this->owner)->postJson("/api/v1/rent-payments/{$due->id}/remind")->assertOk();
    $this->postJson("/api/v1/rent-payments/{$due->id}/remind")->assertConflict();
    $this->postJson("/api/v1/rent-payments/{$later->id}/remind")->assertConflict();
    Notification::assertSentToTimes($this->tenant, RentReminderNotification::class, 1);
});

it('asks no rent after the departure and returns the deposit once the tenant agrees', function () {
    $lease = movedInLease();
    $termination = $this->actingAs($this->tenant)->postJson("/api/v1/leases/{$lease->id}/termination")->assertCreated()->json('data.id');
    $this->postJson("/api/v1/leases/{$lease->id}/termination")->assertStatus(422);
    expect($lease->rentPayments()->whereDate('due_date', '>=', today()->addDays(30))->count())->toBe(0);

    $inspection = "/api/v1/lease-terminations/{$termination}/move-out-inspection";
    $this->actingAs($this->owner)->postJson($inspection, ['deduction_amount' => 0])->assertStatus(422);
    $photo = fn () => [UploadedFile::fake()->image('mur.jpg', 800, 600)];
    $this->post($inspection, ['uploads' => $photo(), 'deduction_amount' => 130001, 'deduction_reason' => 'Peinture'])->assertConflict();
    $this->post($inspection, ['uploads' => $photo(), 'deduction_amount' => 20000, 'deduction_reason' => 'Peinture'])
        ->assertOk()
        ->assertJsonPath('data.move_out_photos.0.url', "/api/v1/leases/{$lease->id}/photos/move-out/0");
    $this->postJson("/api/v1/lease-terminations/{$termination}/return-deposit")->assertConflict();

    $this->actingAs($this->tenant)->get("/api/v1/leases/{$lease->id}/photos/move-out/0")->assertOk();
    $this->postJson("/api/v1/lease-terminations/{$termination}/accept", ['deduction_amount' => 0])->assertConflict();
    $this->postJson("/api/v1/lease-terminations/{$termination}/accept", ['deduction_amount' => 20000])->assertOk();
    expect($lease->fresh()->deposit_status)->toBe(DepositStatus::Returned);

    // Le bien est de nouveau libre : l'annonce peut repartir en relecture.
    $this->actingAs($this->owner)->postJson("/api/v1/listings/{$this->listing->id}/submit")->assertOk();
});

it('blocks the deposit while the deduction is disputed', function () {
    $lease = movedInLease();
    $termination = $this->actingAs($this->tenant)->postJson("/api/v1/leases/{$lease->id}/termination")->json('data.id');
    $base = "/api/v1/lease-terminations/{$termination}";
    $this->postJson("{$base}/dispute")->assertConflict();
    $this->actingAs($this->owner)->post("{$base}/move-out-inspection", [
        'uploads' => [UploadedFile::fake()->image('mur.jpg')], 'deduction_amount' => 20000, 'deduction_reason' => 'Peinture',
    ])->assertOk();
    $this->actingAs($this->tenant)->postJson("{$base}/dispute")->assertOk();

    $this->postJson("{$base}/accept", ['deduction_amount' => 20000])->assertConflict();
    $this->actingAs($this->owner)->postJson("{$base}/return-deposit")->assertConflict();
    $this->postJson("{$base}/move-out-inspection", ['deduction_amount' => 0])->assertConflict();
    expect($lease->fresh()->deposit_status)->toBe(DepositStatus::Held);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->postJson("{$base}/return-deposit")->assertOk();
});
