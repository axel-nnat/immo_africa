<?php

use App\Enums\RentPaymentStatus;
use App\Models\Application;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\RentPayment;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\LatePaymentAlertNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function makeLeaseWithGuarantor(?array $guarantorInfo): Lease
{
    $tenant = User::factory()->create(['role' => 'seeker']);
    $landlord = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $landlord->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $tenant->id,
        'status' => 'lease_signed',
        'is_diaspora' => $guarantorInfo !== null,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
        'guarantor_info' => $guarantorInfo,
    ]);

    return Lease::factory()->create([
        'application_id' => $application->id,
        'listing_id' => $listing->id,
        'tenant_id' => $tenant->id,
        'landlord_id' => $landlord->id,
    ]);
}

it('flags a payment late and alerts both the landlord and the guarantor past 5 days overdue', function () {
    Notification::fake();

    $lease = makeLeaseWithGuarantor(['full_name' => 'Garant Test', 'phone' => '+237655000000']);
    $payment = RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->subDays(6),
        'status' => 'due',
    ]);

    $this->artisan('rent:flag-late-payments')->assertExitCode(0);

    expect($payment->fresh()->status)->toBe(RentPaymentStatus::Late)
        ->and($payment->fresh()->late_alert_sent_at)->not->toBeNull();

    Notification::assertSentTo($lease->landlord, LatePaymentAlertNotification::class);
    Notification::assertSentOnDemand(
        LatePaymentAlertNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routeNotificationFor(SmsChannel::class) === '+237655000000'
    );
});

it('still alerts the landlord when the application has no guarantor', function () {
    Notification::fake();

    $lease = makeLeaseWithGuarantor(null);
    RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->subDays(6),
        'status' => 'due',
    ]);

    $this->artisan('rent:flag-late-payments');

    Notification::assertSentTo($lease->landlord, LatePaymentAlertNotification::class);
    Notification::assertSentOnDemandTimes(LatePaymentAlertNotification::class, 0);
});

it('does not flag a payment only 2 days overdue', function () {
    Notification::fake();

    $lease = makeLeaseWithGuarantor(null);
    $payment = RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->subDays(2),
        'status' => 'due',
    ]);

    $this->artisan('rent:flag-late-payments');

    expect($payment->fresh()->status)->toBe(RentPaymentStatus::Due);
    Notification::assertNothingSent();
});

it('never sends the same late alert twice', function () {
    Notification::fake();

    $lease = makeLeaseWithGuarantor(null);
    RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->subDays(6),
        'status' => 'late',
        'late_alert_sent_at' => now()->subDay(),
    ]);

    $this->artisan('rent:flag-late-payments');

    Notification::assertNothingSent();
});

it('crosses the 5-day threshold correctly across a simulated day change', function () {
    Notification::fake();
    $this->travelTo(now()->startOfDay());

    $lease = makeLeaseWithGuarantor(null);
    $payment = RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->subDays(3),
        'status' => 'due',
    ]);

    $this->artisan('rent:flag-late-payments');
    expect($payment->fresh()->status)->toBe(RentPaymentStatus::Due);

    $this->travel(3)->days(); // maintenant 6 jours de retard

    $this->artisan('rent:flag-late-payments');
    expect($payment->fresh()->status)->toBe(RentPaymentStatus::Late);
});
