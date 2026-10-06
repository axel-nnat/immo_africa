<?php

use App\Models\Lease;
use App\Models\RentPayment;
use App\Notifications\RentReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('sends a reminder for a payment due in exactly 3 days', function () {
    Notification::fake();

    $lease = Lease::factory()->create();
    $payment = RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'month_number' => 1,
        'due_date' => today()->addDays(3),
        'status' => 'due',
        'reminder_sent_at' => null,
    ]);

    $this->artisan('rent:send-reminders')->assertExitCode(0);

    Notification::assertSentTo($lease->tenant, RentReminderNotification::class);
    expect($payment->fresh()->reminder_sent_at)->not->toBeNull();
});

it('does not send a reminder for a payment due in 5 days', function () {
    Notification::fake();

    $lease = Lease::factory()->create();
    RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->addDays(5),
        'status' => 'due',
    ]);

    $this->artisan('rent:send-reminders');

    Notification::assertNothingSent();
});

it('never sends the same reminder twice', function () {
    Notification::fake();

    $lease = Lease::factory()->create();
    RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->addDays(3),
        'status' => 'due',
        'reminder_sent_at' => now()->subHour(), // déjà envoyé
    ]);

    $this->artisan('rent:send-reminders');

    Notification::assertNothingSent();
});

it('does not remind a payment already marked paid', function () {
    Notification::fake();

    $lease = Lease::factory()->create();
    RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->addDays(3),
        'status' => 'paid',
    ]);

    $this->artisan('rent:send-reminders');

    Notification::assertNothingSent();
});

it('reminds correctly across a simulated day change', function () {
    Notification::fake();

    $this->travelTo(now()->startOfDay());

    $lease = Lease::factory()->create();
    $payment = RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'due_date' => today()->addDays(5),
        'status' => 'due',
    ]);

    $this->artisan('rent:send-reminders');
    Notification::assertNothingSent();

    // Deux jours plus tard, l'échéance n'est plus qu'à J-3.
    $this->travel(2)->days();
    $this->artisan('rent:send-reminders');

    Notification::assertSentTo($lease->tenant, RentReminderNotification::class);
    expect($payment->fresh()->reminder_sent_at)->not->toBeNull();
});
