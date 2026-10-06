<?php

use App\Enums\InstallmentStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../../Support/InstallmentTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    configureCinetPayForTests();
    config([
        'payments.installments.max_count' => 3,
        'payments.installments.interval_days' => 10,
        'payments.installments.grace_days' => 3,
        'payments.installments.late_penalty_percent' => 2,
        'payments.amount_multiple' => 5,
    ]);
});

it('le payeur consulte son échéancier avec les règles de retard visibles avant tout paiement', function () {
    $plan = makePlan(150000, 3);
    Sanctum::actingAs(User::findOrFail($plan->payer_id));

    $this->getJson("/api/v1/installment-plans/{$plan->getKey()}")
        ->assertOk()
        ->assertJsonPath('purpose', 'first_rent')
        ->assertJsonPath('purpose_label', 'Premier loyer')
        ->assertJsonPath('total_amount', 150000)
        ->assertJsonPath('installments_count', 3)
        ->assertJsonPath('rules.late_penalty_percent', 2)
        ->assertJsonPath('rules.grace_days', 3)
        ->assertJsonPath('rules.penalty_applied_once', true)
        ->assertJsonCount(3, 'installments')
        ->assertJsonPath('installments.0.total_due', 50000)
        ->assertJsonPath('installments.0.status', 'pending');
});

it('un autre utilisateur reçoit 403 et un visiteur 401', function () {
    $plan = makePlan(150000, 3);

    $this->getJson("/api/v1/installment-plans/{$plan->getKey()}")->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/v1/installment-plans/{$plan->getKey()}")->assertForbidden();
});

it('ouvre le paiement d\'un versement et renvoie le lien de paiement', function () {
    Http::fake(['https://api-checkout.cinetpay.com/v2/payment' => Http::response(['code' => '201', 'data' => ['payment_token' => 't', 'payment_url' => 'https://checkout.cinetpay.com/payment/t']])]);
    $plan = makePlan(150000, 3);
    Sanctum::actingAs(User::findOrFail($plan->payer_id));

    $this->postJson("/api/v1/installments/{$plan->installments[0]->getKey()}/pay")
        ->assertCreated()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('amount', 50000)
        ->assertJsonPath('payment_url', 'https://checkout.cinetpay.com/payment/t');
});

it('ne laisse pas un autre utilisateur payer ce versement', function () {
    Http::fake();
    $plan = makePlan(150000, 3);
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/v1/installments/{$plan->installments[0]->getKey()}/pay")->assertForbidden();
    Http::assertNothingSent();
});

it('répond 409 pour un versement déjà réglé ou hors ordre', function () {
    Http::fake();
    $plan = makePlan(150000, 3);
    Sanctum::actingAs(User::findOrFail($plan->payer_id));

    $this->postJson("/api/v1/installments/{$plan->installments[1]->getKey()}/pay")->assertStatus(409);

    $plan->installments[0]->update(['status' => InstallmentStatus::Paid, 'paid_at' => now()]);
    $this->postJson("/api/v1/installments/{$plan->installments[0]->getKey()}/pay")->assertStatus(409);
});

it('exige l\'authentification pour payer', function () {
    $plan = makePlan(150000, 3);

    $this->postJson("/api/v1/installments/{$plan->installments[0]->getKey()}/pay")->assertUnauthorized();
});
