<?php

use App\Enums\PaymentStatus;
use App\Services\Payments\CinetPayClient;
use App\Services\Payments\Data\PaymentIntent;
use App\Services\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const CP_INIT_URL = 'https://api-checkout.cinetpay.com/v2/payment';
const CP_CHECK_URL = 'https://api-checkout.cinetpay.com/v2/payment/check';

function cinetPayClient(): CinetPayClient
{
    return new CinetPayClient([
        'api_key' => 'cle-api-de-test',
        'site_id' => '105888112',
        'base_url' => 'https://api-checkout.cinetpay.com/v2',
        'notify_url' => 'https://immoafrica.test/api/webhooks/cinetpay',
        'channels' => 'MOBILE_MONEY',
        'language' => 'fr',
        'amount_multiple' => 5,
        'timeout' => 5,
    ]);
}

function intent(int $amount = 50000, string $description = 'Caution de location'): PaymentIntent
{
    return new PaymentIntent(reference: 'IA12T1ABCD', amount: $amount, currency: 'XAF', description: $description);
}

it('initie un paiement et renvoie le lien de paiement', function () {
    Http::fake([CP_INIT_URL => Http::response([
        'code' => '201',
        'message' => 'CREATED',
        'data' => ['payment_token' => 'tok123', 'payment_url' => 'https://checkout.cinetpay.com/payment/tok123'],
    ])]);

    $result = cinetPayClient()->initiate(intent());

    expect($result->paymentUrl)->toBe('https://checkout.cinetpay.com/payment/tok123')
        ->and($result->paymentToken)->toBe('tok123');

    Http::assertSent(function (Request $request) {
        return $request->url() === CP_INIT_URL
            && $request['transaction_id'] === 'IA12T1ABCD'
            && $request['amount'] === 50000
            && $request['currency'] === 'XAF'
            && $request['notify_url'] === 'https://immoafrica.test/api/webhooks/cinetpay';
    });
});

it('nettoie les caractères spéciaux déconseillés dans la description', function () {
    Http::fake([CP_INIT_URL => Http::response(['code' => '201', 'data' => ['payment_token' => 't', 'payment_url' => 'https://x']])]);

    cinetPayClient()->initiate(intent(description: 'Loyer #3 / Akwa & co_$'));

    Http::assertSent(fn (Request $r) => ! preg_match('/[#\/$_&]/', $r['description']));
});

it('refuse un montant non multiple de 5 sans jamais appeler CinetPay', function () {
    Http::fake();

    try {
        cinetPayClient()->initiate(intent(50003));
        $this->fail('Une exception était attendue.');
    } catch (PaymentGatewayException $e) {
        expect($e->retryable)->toBeFalse();
    }

    Http::assertNothingSent();
});

it('refuse un montant nul ou négatif sans appeler CinetPay', function (int $amount) {
    Http::fake();

    expect(fn () => cinetPayClient()->initiate(intent($amount)))->toThrow(PaymentGatewayException::class);
    Http::assertNothingSent();
})->with([0, -500]);

it('signale un refus explicite de CinetPay comme non réessayable', function () {
    Http::fake([CP_INIT_URL => Http::response(['code' => '-1', 'message' => 'MINIMUM_REQUIRED_FIELDS'])]);

    try {
        cinetPayClient()->initiate(intent());
        $this->fail('Une exception était attendue.');
    } catch (PaymentGatewayException $e) {
        expect($e->retryable)->toBeFalse()->and($e->gatewayCode)->toBe('-1');
    }
});

it('signale une erreur 5xx comme réessayable', function () {
    Http::fake([CP_INIT_URL => Http::response('boom', 503)]);

    try {
        cinetPayClient()->initiate(intent());
        $this->fail('Une exception était attendue.');
    } catch (PaymentGatewayException $e) {
        expect($e->retryable)->toBeTrue();
    }
});

it('signale une coupure réseau comme réessayable', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    try {
        cinetPayClient()->initiate(intent());
        $this->fail('Une exception était attendue.');
    } catch (PaymentGatewayException $e) {
        expect($e->retryable)->toBeTrue();
    }
});

it('ne met jamais la clé API dans le message d\'une exception', function () {
    Http::fake([CP_INIT_URL => Http::response('boom', 500)]);

    try {
        cinetPayClient()->initiate(intent());
    } catch (PaymentGatewayException $e) {
        expect($e->getMessage())->not->toContain('cle-api-de-test');
    }
});

it('normalise le statut ACCEPTED en succès avec le montant en entier', function () {
    Http::fake([CP_CHECK_URL => Http::response([
        'code' => '00',
        'message' => 'SUCCES',
        'data' => ['amount' => '50000', 'currency' => 'xaf', 'status' => 'ACCEPTED', 'payment_method' => 'OM',
            'operator_id' => 'MP220915.2257.A76307', 'payment_date' => '2026-09-30 10:15:00'],
    ])]);

    $status = cinetPayClient()->checkStatus('IA12T1ABCD');

    expect($status->status)->toBe(PaymentStatus::Succeeded)
        ->and($status->amount)->toBe(50000)
        ->and($status->currency)->toBe('XAF')
        ->and($status->paymentMethod)->toBe('OM')
        ->and($status->paymentDate)->toBe('2026-09-30 10:15:00');
});

it('normalise REFUSED en échec', function () {
    Http::fake([CP_CHECK_URL => Http::response([
        'code' => '627', 'message' => 'TRANSACTION_CANCEL',
        'data' => ['amount' => '50000', 'currency' => 'XAF', 'status' => 'REFUSED', 'payment_date' => ' '],
    ])]);

    $status = cinetPayClient()->checkStatus('IA12T1ABCD');

    expect($status->status)->toBe(PaymentStatus::Failed)->and($status->paymentDate)->toBeNull();
});

it('reste « pending » pour tout statut inconnu ou en attente du client', function (array $body) {
    Http::fake([CP_CHECK_URL => Http::response($body)]);

    expect(cinetPayClient()->checkStatus('IA12T1ABCD')->status)->toBe(PaymentStatus::Pending);
})->with([
    'attente client' => [['code' => '662', 'data' => ['amount' => '50000', 'currency' => 'XAF', 'status' => 'WAITING_FOR_CUSTOMER']]],
    'transaction introuvable, sans données' => [['code' => '625', 'message' => 'TRANSACTION_NOT_FOUND']],
    'corps vide' => [[]],
]);

it('envoie la référence, la clé et le site_id à la vérification', function () {
    Http::fake([CP_CHECK_URL => Http::response(['code' => '662', 'data' => ['status' => 'WAITING_FOR_CUSTOMER']])]);

    cinetPayClient()->checkStatus('IA12T1ABCD');

    Http::assertSent(fn (Request $r) => $r['transaction_id'] === 'IA12T1ABCD' && $r['site_id'] === '105888112' && $r['apikey'] === 'cle-api-de-test');
});
