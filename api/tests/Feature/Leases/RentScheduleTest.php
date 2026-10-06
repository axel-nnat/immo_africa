<?php

use App\Enums\RentPaymentStatus;
use App\Models\Lease;
use App\Services\Leases\RentScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('generates exactly one rent_payment per month of the lease duration', function () {
    $lease = Lease::factory()->create([
        'duration_months' => 12,
        'monthly_rent' => 150000,
        'monthly_charges' => 10000,
        'starts_at' => '2026-10-01',
    ]);

    $payments = app(RentScheduleService::class)->generateForLease($lease);

    expect($payments)->toHaveCount(12)
        ->and($payments->first()->month_number)->toBe(1)
        ->and($payments->first()->due_date->toDateString())->toBe('2026-10-01')
        ->and($payments->last()->month_number)->toBe(12)
        ->and($payments->last()->due_date->toDateString())->toBe('2027-09-01')
        ->and($payments->first()->rent_amount)->toBe(150000)
        ->and($payments->first()->charges_amount)->toBe(10000)
        ->and($payments->first()->status)->toBe(RentPaymentStatus::Due);
});

it('is idempotent: calling it twice never duplicates rows', function () {
    $lease = Lease::factory()->create(['duration_months' => 6]);
    $service = app(RentScheduleService::class);

    $service->generateForLease($lease);
    $second = $service->generateForLease($lease);

    expect($second)->toHaveCount(6)
        ->and($lease->rentPayments()->count())->toBe(6);
});

it('marks a payment as paid and generates a quittance PDF path', function () {
    $lease = Lease::factory()->create(['duration_months' => 3]);
    $payments = app(RentScheduleService::class)->generateForLease($lease);
    $firstPayment = $payments->first();

    $updated = app(RentScheduleService::class)->markAsPaid($firstPayment);

    expect($updated->status)->toBe(RentPaymentStatus::Paid)
        ->and($updated->paid_at)->not->toBeNull()
        ->and($updated->quittance_pdf_path)->not->toBeNull()
        ->and($updated->quittance_pdf_path)->toContain((string) $lease->id);
});
