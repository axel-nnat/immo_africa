<?php

use App\Enums\PaymentPurpose;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../../Support/PaymentTestHelpers.php';

uses(RefreshDatabase::class);

const SVC_INIT_URL = 'https://api-checkout.cinetpay.com/v2/payment';
const SVC_CHECK_URL = 'https://api-checkout.cinetpay.com/v2/payment/check';

beforeEach(function () {
    configureCinetPayForTests();
    Event::fake([PaymentSucceeded::class, PaymentFailed::class]);
});

function paymentService(): PaymentService
{
    return app(PaymentService::class);
}

/* ---------- Initiation ---------- */

it('initie un paiement : référence unique, lien de paiement, montant fixé côté serveur', function () {
    Http::fake([SVC_INIT_URL => Http::response(['code' => '201', 'data' => ['payment_token' => 't', 'payment_url' => 'https://checkout.cinetpay.com/payment/t']])]);
    $payer = User::factory()->create();

    $payment = paymentService()->initiate($payer, PaymentPurpose::Deposit, 150000, $payer);

    expect($payment->status)->toBe('pending')
        ->and((int) $payment->amount)->toBe(150000)
        ->and($payment->currency)->toBe('XAF')
        ->and((int) $payment->attempts)->toBe(1)
        ->and($payment->provider_reference)->toStartWith('IA'.$payment->getKey().'T1')
        ->and($payment->payment_url)->toBe('https://checkout.cinetpay.com/payment/t')
        ->and((int) $payment->payer_id)->toBe($payer->getKey());
});

it('refuse d\'initier un paiement de montant nul ou négatif', function (int $amount) {
    Http::fake();
    $payer = User::factory()->create();

    expect(fn () => paymentService()->initiate($payer, PaymentPurpose::Deposit, $amount, $payer))
        ->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
    expect(Payment::count())->toBe(0);
})->with([0, -5000]);

it('marque un montant non multiple de 5 comme refusé, sans appeler CinetPay ni planifier de relance', function () {
    Http::fake();
    $payer = User::factory()->create();

    $payment = paymentService()->initiate($payer, PaymentPurpose::Deposit, 50003, $payer);

    Http::assertNothingSent();
    expect($payment->status)->toBe('failed')
        ->and($payment->failure_reason)->toBe('gateway_rejected')
        ->and($payment->next_retry_at)->toBeNull();
});

it('planifie une relance quand CinetPay est indisponible (5xx)', function () {
    Http::fake([SVC_INIT_URL => Http::response('boom', 503)]);
    $payer = User::factory()->create();

    $payment = paymentService()->initiate($payer, PaymentPurpose::FirstRent, 75000, $payer);

    expect($payment->status)->toBe('failed')
        ->and($payment->failure_reason)->toBe('gateway_unavailable')
        ->and($payment->next_retry_at)->not->toBeNull()
        ->and((int) $payment->attempts)->toBe(1);
});

it('planifie une relance après une coupure réseau', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));
    $payer = User::factory()->create();

    $payment = paymentService()->initiate($payer, PaymentPurpose::FirstRent, 75000, $payer);

    expect($payment->failure_reason)->toBe('gateway_unavailable')->and($payment->next_retry_at)->not->toBeNull();
});

it('ne planifie aucune relance quand CinetPay refuse explicitement la requête', function () {
    Http::fake([SVC_INIT_URL => Http::response(['code' => '-1', 'message' => 'INVALID'])]);
    $payer = User::factory()->create();

    $payment = paymentService()->initiate($payer, PaymentPurpose::FirstRent, 75000, $payer);

    expect($payment->failure_reason)->toBe('gateway_rejected')->and($payment->next_retry_at)->toBeNull();
});

/* ---------- Contre-vérification ---------- */

it('valide un paiement ACCEPTED de même montant et émet PaymentSucceeded une seule fois', function () {
    Http::fake([SVC_CHECK_URL => Http::response(checkResponse('ACCEPTED'))]);
    $payment = makePayment();

    $first = paymentService()->reconcile($payment);
    $second = paymentService()->reconcile($payment);

    expect($first->status)->toBe('succeeded')
        ->and($first->paid_at)->not->toBeNull()
        ->and($first->payment_method)->toBe('OM')
        ->and($second->status)->toBe('succeeded');

    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

it('place en revue manuelle un paiement ACCEPTED dont le montant diffère, sans jamais valider', function () {
    Http::fake([SVC_CHECK_URL => Http::response(checkResponse('ACCEPTED', amount: '5000'))]);
    $payment = makePayment(['amount' => 50000]);

    $fresh = paymentService()->reconcile($payment);

    expect($fresh->status)->toBe('needs_review')->and($fresh->failure_reason)->toBe('amount_mismatch');
    Event::assertNotDispatched(PaymentSucceeded::class);
});

it('place en revue manuelle un paiement reçu après expiration', function () {
    Http::fake([SVC_CHECK_URL => Http::response(checkResponse('ACCEPTED'))]);
    $payment = makePayment(['status' => 'expired']);

    $fresh = paymentService()->reconcile($payment);

    expect($fresh->status)->toBe('needs_review')->and($fresh->failure_reason)->toBe('paid_after_expired');
    Event::assertNotDispatched(PaymentSucceeded::class);
});

it('marque un paiement REFUSED comme échoué et émet PaymentFailed', function () {
    Http::fake([SVC_CHECK_URL => Http::response(checkResponse('REFUSED', code: '627'))]);
    $payment = makePayment();

    $fresh = paymentService()->reconcile($payment);

    expect($fresh->status)->toBe('failed')->and($fresh->failure_reason)->toBe('refused');
    Event::assertDispatched(PaymentFailed::class, fn ($e) => $e->reason === 'refused');
    Event::assertNotDispatched(PaymentSucceeded::class);
});

it('laisse un paiement en attente du client à l\'état pending', function () {
    Http::fake([SVC_CHECK_URL => Http::response(checkResponse('WAITING_FOR_CUSTOMER', code: '662'))]);
    $payment = makePayment();

    expect(paymentService()->reconcile($payment)->status)->toBe('pending');
    Event::assertNothingDispatched();
});

it('ne rappelle pas CinetPay pour un paiement déjà réussi', function () {
    Http::fake();
    $payment = makePayment(['status' => 'succeeded']);

    paymentService()->reconcile($payment);

    Http::assertNothingSent();
});

it('ne fait jamais repasser un paiement réussi à un autre statut', function () {
    Http::fake([SVC_CHECK_URL => Http::response(checkResponse('REFUSED', code: '627'))]);
    $payment = makePayment(['status' => 'succeeded']);

    expect(paymentService()->reconcile($payment)->status)->toBe('succeeded');
});
