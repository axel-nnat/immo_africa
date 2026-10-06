<?php

use App\Enums\PaymentPurpose;
use App\Models\InstallmentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../../Support/InstallmentTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    configureCinetPayForTests();
    config([
        'payments.installments.max_count' => 3,
        'payments.installments.fractionable_purposes' => ['first_rent', 'monthly_rent'],
        'payments.amount_multiple' => 5,
    ]);
});

it('autorise le fractionnement du premier loyer et des loyers mensuels (Tome III 1.6)', function (PaymentPurpose $purpose, int $count) {
    $plan = makePlan(150000, $count, purpose: $purpose);

    expect($plan->installments)->toHaveCount($count);
})->with([
    'premier loyer en 3 fois' => [PaymentPurpose::FirstRent, 3],
    'loyer mensuel en 2 fois' => [PaymentPurpose::MonthlyRent, 2],
    'loyer mensuel en 3 fois' => [PaymentPurpose::MonthlyRent, 3],
]);

it('refuse de fractionner la caution, les frais et les réservations, sans rien écrire', function (PaymentPurpose $purpose) {
    expect(fn () => makePlan(150000, 2, purpose: $purpose))->toThrow(DomainException::class);
    expect(InstallmentPlan::count())->toBe(0);
})->with([
    'caution' => [PaymentPurpose::Deposit],
    'frais de dossier' => [PaymentPurpose::DossierFee],
    'frais de rédaction du bail' => [PaymentPurpose::LeaseDraftingFee],
    'réservation' => [PaymentPurpose::Booking],
]);

it('accepte le règlement en une seule fois pour tous les paiements, caution comprise', function (PaymentPurpose $purpose) {
    $plan = makePlan(75000, 1, purpose: $purpose);

    expect($plan->installments)->toHaveCount(1)->and($plan->installments[0]->amount)->toBe(75000);
})->with([
    PaymentPurpose::Deposit,
    PaymentPurpose::FirstRent,
    PaymentPurpose::MonthlyRent,
    PaymentPurpose::DossierFee,
    PaymentPurpose::LeaseDraftingFee,
    PaymentPurpose::Booking,
]);

it('la règle est réversible par configuration (décision 0035)', function () {
    config(['payments.installments.fractionable_purposes' => ['deposit']]);

    expect(makePlan(150000, 3, purpose: PaymentPurpose::Deposit)->installments)->toHaveCount(3);
    expect(fn () => makePlan(150000, 3, User::factory()->create(), purpose: PaymentPurpose::FirstRent))->toThrow(DomainException::class);
});
