<?php

use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\CinetPaySignatureVerifier;
use Illuminate\Support\Str;

/*
 * Aides communes aux tests de paiement.
 * SI la table `payments` héritée de l'Étape 0 possède des colonnes NOT NULL non gérées
 * (voir `php artisan payments:check-schema`), ajuste makePayment() ICI, à un seul endroit.
 */

function configureCinetPayForTests(): void
{
    config([
        'cinetpay.api_key' => 'cle-api-de-test',
        'cinetpay.site_id' => '105888112',
        'cinetpay.secret_key' => 'secret-de-test',
        'cinetpay.base_url' => 'https://api-checkout.cinetpay.com/v2',
        'cinetpay.currency' => 'XAF',
    ]);
}

function makePayment(array $overrides = []): Payment
{
    $user = User::factory()->create();

    $payment = new Payment;
    $payment->forceFill(array_merge([
        'payable_type' => $user->getMorphClass(),
        'payable_id' => $user->getKey(),
        'payer_id' => $user->getKey(),
        'purpose' => 'deposit',
        'description' => 'Caution de location',
        'amount' => 50000,
        'currency' => 'XAF',
        'status' => 'pending',
        'provider' => 'cinetpay',
        'provider_reference' => 'IA'.strtoupper(Str::random(10)),
        'attempts' => 1,
    ], $overrides))->save();

    return $payment->refresh();
}

/** @return array{0: array<string, string>, 1: string} [payload, x-token] */
function signedWebhook(string $reference, string $amount = '50000'): array
{
    $payload = [
        'cpm_site_id' => '105888112',
        'cpm_trans_id' => $reference,
        'cpm_trans_date' => '2026-09-30 10:15:00',
        'cpm_amount' => $amount,
        'cpm_currency' => 'XAF',
        'signature' => 'sig-de-test',
        'payment_method' => 'OM',
        'cel_phone_num' => '691234567',
        'cpm_phone_prefixe' => '237',
        'cpm_language' => 'fr',
        'cpm_version' => 'V2',
        'cpm_payment_config' => 'SINGLE',
        'cpm_page_action' => 'PAYMENT',
        'cpm_custom' => '',
        'cpm_designation' => 'Caution de location',
        'cpm_error_message' => 'SUCCES',
    ];

    $verifier = new CinetPaySignatureVerifier((string) config('cinetpay.secret_key'), (array) config('cinetpay.signature_fields'));

    return [$payload, $verifier->sign($payload)];
}

function checkResponse(string $status, string $amount = '50000', string $code = '00'): array
{
    return [
        'code' => $code,
        'message' => 'TEST',
        'data' => ['amount' => $amount, 'currency' => 'XAF', 'status' => $status, 'payment_method' => 'OM',
            'operator_id' => 'MP.TEST', 'payment_date' => '2026-09-30 10:15:00'],
    ];
}
