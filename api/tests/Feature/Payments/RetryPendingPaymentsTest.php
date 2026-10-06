<?php

use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Jobs\Payments\RetryPendingPayments;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../../Support/PaymentTestHelpers.php';

uses(RefreshDatabase::class);

const RETRY_INIT_URL = 'https://api-checkout.cinetpay.com/v2/payment';
const RETRY_CHECK_URL = 'https://api-checkout.cinetpay.com/v2/payment/check';

beforeEach(function () {
    configureCinetPayForTests();
    Event::fake([PaymentSucceeded::class, PaymentFailed::class]);
});

function ageTimestamps(Payment $payment, int $minutes): void
{
    Payment::whereKey($payment->getKey())->update([
        'created_at' => now()->subMinutes($minutes),
        'updated_at' => now()->subMinutes($minutes),
    ]);
}

function runRetryJob(): void
{
    (new RetryPendingPayments)->handle(app(PaymentService::class));
}

it('récupère un paiement dont la notification n\'est jamais arrivée', function () {
    Http::fake([RETRY_CHECK_URL => Http::response(checkResponse('ACCEPTED'))]);
    $payment = makePayment();
    ageTimestamps($payment, 10);

    runRetryJob();

    expect($payment->refresh()->status)->toBe('succeeded');
    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

it('ne touche pas un paiement trop récent', function () {
    Http::fake();
    $payment = makePayment();

    runRetryJob();

    Http::assertNothingSent();
    expect($payment->refresh()->status)->toBe('pending');
});

it('expire un paiement resté en attente au-delà du délai', function () {
    Http::fake([RETRY_CHECK_URL => Http::response(checkResponse('WAITING_FOR_CUSTOMER', code: '662'))]);
    $payment = makePayment();
    ageTimestamps($payment, 120);

    runRetryJob();

    expect($payment->refresh()->status)->toBe('expired')->and($payment->failure_reason)->toBe('expired_unpaid');
    Event::assertDispatched(PaymentFailed::class, fn ($e) => $e->reason === 'expired_unpaid');
});

it('n\'expire pas un paiement encore dans le délai', function () {
    Http::fake([RETRY_CHECK_URL => Http::response(checkResponse('WAITING_FOR_CUSTOMER', code: '662'))]);
    $payment = makePayment();
    ageTimestamps($payment, 20);

    runRetryJob();

    expect($payment->refresh()->status)->toBe('pending');
});

it('continue sans planter quand CinetPay est injoignable pendant la relance', function () {
    Http::fake([RETRY_CHECK_URL => Http::response('boom', 503)]);
    $payment = makePayment();
    ageTimestamps($payment, 10);

    runRetryJob();

    expect($payment->refresh()->status)->toBe('pending');
});

it('relance l\'initiation d\'un paiement dont l\'appel avait échoué, avec une nouvelle référence', function () {
    Http::fake([RETRY_INIT_URL => Http::response(['code' => '201', 'data' => ['payment_token' => 't', 'payment_url' => 'https://checkout.cinetpay.com/payment/t']])]);
    $payment = makePayment([
        'status' => 'failed',
        'failure_reason' => 'gateway_unavailable',
        'next_retry_at' => now()->subMinute(),
        'attempts' => 1,
    ]);
    $oldReference = $payment->provider_reference;

    runRetryJob();

    $payment->refresh();
    expect($payment->status)->toBe('pending')
        ->and((int) $payment->attempts)->toBe(2)
        ->and($payment->provider_reference)->not->toBe($oldReference)
        ->and($payment->provider_reference)->toContain('T2')
        ->and($payment->payment_url)->toBe('https://checkout.cinetpay.com/payment/t')
        ->and($payment->next_retry_at)->toBeNull();
});

it('ne relance pas avant l\'échéance prévue', function () {
    Http::fake();
    $payment = makePayment(['status' => 'failed', 'failure_reason' => 'gateway_unavailable', 'next_retry_at' => now()->addMinutes(30)]);

    runRetryJob();

    Http::assertNothingSent();
    expect($payment->refresh()->status)->toBe('failed');
});

it('ne relance jamais un paiement refusé par la passerelle', function () {
    Http::fake();
    $payment = makePayment(['status' => 'failed', 'failure_reason' => 'refused', 'next_retry_at' => now()->subMinute()]);

    runRetryJob();

    Http::assertNothingSent();
    expect($payment->refresh()->status)->toBe('failed');
});

it('ne relance plus au-delà du nombre maximal de tentatives', function () {
    Http::fake();
    $payment = makePayment(['status' => 'failed', 'failure_reason' => 'gateway_unavailable', 'next_retry_at' => now()->subMinute(), 'attempts' => 5]);

    runRetryJob();

    Http::assertNothingSent();
    expect((int) $payment->refresh()->attempts)->toBe(5);
});
