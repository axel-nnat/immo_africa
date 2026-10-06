<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../../Support/PaymentTestHelpers.php';

uses(RefreshDatabase::class);

it('le payeur consulte son paiement, sans code technique interne', function () {
    $payment = makePayment(['payment_url' => 'https://checkout.cinetpay.com/payment/x', 'failure_reason' => 'gateway_unavailable']);
    Sanctum::actingAs(User::findOrFail($payment->payer_id));

    $this->getJson("/api/v1/payments/{$payment->getKey()}")
        ->assertOk()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('amount', 50000)
        ->assertJsonPath('payment_url', 'https://checkout.cinetpay.com/payment/x')
        ->assertJsonMissingPath('failure_reason')
        ->assertJsonMissingPath('gateway_payload');
});

it('un autre utilisateur reçoit un 403', function () {
    $payment = makePayment();
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/payments/{$payment->getKey()}")->assertForbidden();
});

it('un visiteur non authentifié reçoit un 401', function () {
    $payment = makePayment();

    $this->getJson("/api/v1/payments/{$payment->getKey()}")->assertUnauthorized();
});

it('ne renvoie plus le lien de paiement une fois le paiement confirmé', function () {
    $payment = makePayment(['status' => 'succeeded', 'payment_url' => 'https://checkout.cinetpay.com/payment/x']);
    Sanctum::actingAs(User::findOrFail($payment->payer_id));

    $this->getJson("/api/v1/payments/{$payment->getKey()}")
        ->assertOk()
        ->assertJsonPath('status', 'succeeded')
        ->assertJsonPath('payment_url', null);
});
