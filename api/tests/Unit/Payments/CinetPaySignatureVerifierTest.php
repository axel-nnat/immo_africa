<?php

use App\Services\Payments\CinetPaySignatureVerifier;

const TEST_SIGNATURE_FIELDS = [
    'cpm_site_id', 'cpm_trans_id', 'cpm_trans_date', 'cpm_amount', 'cpm_currency', 'signature',
    'payment_method', 'cel_phone_num', 'cpm_phone_prefixe', 'cpm_language', 'cpm_version',
    'cpm_payment_config', 'cpm_page_action', 'cpm_custom', 'cpm_designation', 'cpm_error_message',
];

function verifierPayload(array $overrides = []): array
{
    return array_merge([
        'cpm_site_id' => '105888112',
        'cpm_trans_id' => 'IA12T1ABCD',
        'cpm_trans_date' => '2026-09-30 10:15:00',
        'cpm_amount' => '50000',
        'cpm_currency' => 'XAF',
        'signature' => 'abc123',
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
    ], $overrides);
}

it('accepte un token calculé avec la bonne clé secrète', function () {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();

    expect($verifier->verify($payload, $verifier->sign($payload)))->toBeTrue();
});

it('accepte un token en majuscules (comparaison insensible à la casse)', function () {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();

    expect($verifier->verify($payload, strtoupper($verifier->sign($payload))))->toBeTrue();
});

it('rejette un token calculé avec une autre clé secrète', function () {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);
    $attacker = new CinetPaySignatureVerifier('autre-secret', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();

    expect($verifier->verify($payload, $attacker->sign($payload)))->toBeFalse();
});

it('rejette une notification dont le montant a été modifié après signature', function () {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();
    $token = $verifier->sign($payload);

    $tampered = verifierPayload(['cpm_amount' => '5']);

    expect($verifier->verify($tampered, $token))->toBeFalse();
});

it('rejette une notification dont la référence de transaction a été modifiée', function () {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();
    $token = $verifier->sign($payload);

    expect($verifier->verify(verifierPayload(['cpm_trans_id' => 'IA99T1ZZZZ']), $token))->toBeFalse();
});

it('rejette tout token absent, vide ou blanc', function (?string $token) {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);

    expect($verifier->verify(verifierPayload(), $token))->toBeFalse();
})->with([null, '', '   ']);

it('rejette tout si la clé secrète n\'est pas configurée', function () {
    $verifier = new CinetPaySignatureVerifier('', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();
    $token = hash_hmac('sha256', implode('', array_map(fn ($f) => $payload[$f] ?? '', TEST_SIGNATURE_FIELDS)), '');

    expect($verifier->verify($payload, $token))->toBeFalse();
});

it('traite un champ manquant comme une chaîne vide, sans erreur', function () {
    $verifier = new CinetPaySignatureVerifier('secret-de-test', TEST_SIGNATURE_FIELDS);
    $payload = verifierPayload();
    unset($payload['cpm_custom']);

    expect($verifier->verify($payload, $verifier->sign($payload)))->toBeTrue();
});
