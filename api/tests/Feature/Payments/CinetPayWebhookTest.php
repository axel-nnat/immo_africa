<?php

use App\Jobs\Payments\ProcessCinetPayNotification;
use App\Models\PaymentWebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

require_once __DIR__.'/../../Support/PaymentTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    configureCinetPayForTests();
    Bus::fake([ProcessCinetPayNotification::class]);
});

it('rejette et journalise un webhook à signature invalide (test de sécurité critique)', function () {
    Log::spy();
    $payment = makePayment();
    [$payload] = signedWebhook($payment->provider_reference);

    $this->post('/api/webhooks/cinetpay', $payload, ['x-token' => str_repeat('a', 64)])
        ->assertStatus(403)
        ->assertJson(['status' => 'rejected_signature']);

    Bus::assertNotDispatched(ProcessCinetPayNotification::class);
    expect($payment->refresh()->status)->toBe('pending');

    $log = PaymentWebhookLog::latest('id')->first();
    expect($log->outcome)->toBe('rejected_signature')
        ->and($log->signature_valid)->toBeFalse()
        ->and($log->provider_reference)->toBe($payment->provider_reference);

    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => $message === 'payments.webhook.invalid_signature');
});

it('rejette un webhook sans en-tête x-token', function () {
    $payment = makePayment();
    [$payload] = signedWebhook($payment->provider_reference);

    $this->post('/api/webhooks/cinetpay', $payload)->assertStatus(403);

    Bus::assertNotDispatched(ProcessCinetPayNotification::class);
    expect(PaymentWebhookLog::latest('id')->first()->token_present)->toBeFalse();
});

it('rejette un webhook dont le montant a été falsifié après signature', function () {
    $payment = makePayment();
    [$payload, $token] = signedWebhook($payment->provider_reference, '50000');
    $payload['cpm_amount'] = '5';

    $this->post('/api/webhooks/cinetpay', $payload, ['x-token' => $token])->assertStatus(403);

    Bus::assertNotDispatched(ProcessCinetPayNotification::class);
});

it('accepte un webhook valide, journalise et confie la contre-vérification à la file', function () {
    $payment = makePayment();
    [$payload, $token] = signedWebhook($payment->provider_reference);

    $this->post('/api/webhooks/cinetpay', $payload, ['x-token' => $token])
        ->assertOk()
        ->assertJson(['status' => 'accepted']);

    Bus::assertDispatched(ProcessCinetPayNotification::class, fn ($job) => $job->paymentId === $payment->getKey());
    // Le webhook seul ne change JAMAIS le statut : seule la contre-vérification le fait.
    expect($payment->refresh()->status)->toBe('pending');
    expect(PaymentWebhookLog::latest('id')->first()->outcome)->toBe('accepted');
});

it('répond 404 et journalise une transaction inconnue mais correctement signée', function () {
    [$payload, $token] = signedWebhook('IAINCONNU123');

    $this->post('/api/webhooks/cinetpay', $payload, ['x-token' => $token])
        ->assertStatus(404)
        ->assertJson(['status' => 'unknown_payment']);

    Bus::assertNotDispatched(ProcessCinetPayNotification::class);
    expect(PaymentWebhookLog::latest('id')->first()->outcome)->toBe('unknown_payment');
});

it('ignore un doublon de notification sur un paiement déjà réussi', function () {
    $payment = makePayment(['status' => 'succeeded']);
    [$payload, $token] = signedWebhook($payment->provider_reference);

    $this->post('/api/webhooks/cinetpay', $payload, ['x-token' => $token])
        ->assertOk()
        ->assertJson(['status' => 'ignored_duplicate']);

    Bus::assertNotDispatched(ProcessCinetPayNotification::class);
});

it('masque le numéro de téléphone dans le journal des webhooks', function () {
    $payment = makePayment();
    [$payload, $token] = signedWebhook($payment->provider_reference);

    $this->post('/api/webhooks/cinetpay', $payload, ['x-token' => $token])->assertOk();

    expect(PaymentWebhookLog::latest('id')->first()->payload['cel_phone_num'])->toBe('******567');
});

it('répond au test GET de l\'URL de notification', function () {
    $this->get('/api/webhooks/cinetpay')->assertOk()->assertJson(['status' => 'ok']);
});
