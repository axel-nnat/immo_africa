<?php

namespace App\Services\Payments;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Exceptions\PaymentsNotOpenException;
use App\Jobs\Payments\ProcessCinetPayNotification;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Models\User;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\SignatureVerifier;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Data\PaymentIntent;
use App\Services\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Orchestre le cycle de vie d'un paiement. Le montant est TOUJOURS fixé côté serveur
 * (jamais reçu du client). Les champs sont écrits via forceFill : indépendant de $fillable.
 * Aucun effet métier n'est déclenché sans signature valide ET contre-vérification CinetPay.
 */
final class PaymentService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly SignatureVerifier $verifier,
    ) {}

    public function initiate(User $payer, PaymentPurpose $purpose, int $amount, Model $payable, ?string $description = null): Payment
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Le montant d\'un paiement doit être strictement positif.');
        }
        if (! PaymentAvailability::open()) {
            throw new PaymentsNotOpenException;
        }

        $payment = new Payment;
        $payment->forceFill([
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'payer_id' => $payer->getKey(),
            'purpose' => $purpose->value,
            'description' => $description ?? $purpose->label(),
            'amount' => $amount,
            'currency' => (string) config('cinetpay.currency', 'XAF'),
            'status' => PaymentStatus::Pending->value,
            'provider' => 'cinetpay',
            'attempts' => 0,
        ])->save();

        $this->startAttempt($payment);

        return $payment->refresh();
    }

    /** Relance l'initiation d'un paiement dont l'appel à CinetPay avait échoué (panne réseau / 5xx). */
    public function retryInitiation(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment) {
            $p = Payment::whereKey($payment->getKey())->lockForUpdate()->first();
            $max = (int) config('cinetpay.retry.max_attempts', 5);

            if (
                $p === null
                || PaymentStatus::fromValue($p->status) !== PaymentStatus::Failed
                || $p->failure_reason !== 'gateway_unavailable'
                || (int) $p->attempts >= $max
            ) {
                return $payment;
            }

            $this->startAttempt($p);

            return $p->refresh();
        });
    }

    /**
     * Point d'entrée du webhook : vérifie la signature, journalise, puis délègue la
     * contre-vérification à une file. Réponse rapide, aucun effet métier ici.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $token, ?string $ip): WebhookResult
    {
        $reference = isset($payload['cpm_trans_id']) && is_scalar($payload['cpm_trans_id'])
            ? (string) $payload['cpm_trans_id']
            : null;
        $tokenPresent = trim((string) $token) !== '';

        if (! $this->verifier->verify($payload, $token)) {
            $this->logWebhook($payload, $ip, $reference, null, false, $tokenPresent, 'rejected_signature');
            Log::warning('payments.webhook.invalid_signature', ['reference' => $reference, 'ip' => $ip, 'token_present' => $tokenPresent]);

            return WebhookResult::rejectedSignature();
        }

        $payment = $reference !== null ? Payment::where('provider_reference', $reference)->first() : null;

        if ($payment === null) {
            $this->logWebhook($payload, $ip, $reference, null, true, $tokenPresent, 'unknown_payment');
            Log::notice('payments.webhook.unknown_payment', ['reference' => $reference]);

            return WebhookResult::unknownPayment();
        }

        if (PaymentStatus::fromValue($payment->status) === PaymentStatus::Succeeded) {
            $this->logWebhook($payload, $ip, $reference, $payment->getKey(), true, $tokenPresent, 'ignored_duplicate');

            return WebhookResult::duplicate();
        }

        $this->logWebhook($payload, $ip, $reference, $payment->getKey(), true, $tokenPresent, 'accepted');
        ProcessCinetPayNotification::dispatch((int) $payment->getKey());

        return WebhookResult::accepted();
    }

    /**
     * Contre-vérifie auprès de CinetPay puis applique le résultat. Idempotent et
     * protégé contre les courses (webhook + relance simultanés) par verrou de ligne.
     *
     * @throws PaymentGatewayException si CinetPay est injoignable (le job retentera)
     */
    public function reconcile(int|Payment $payment): ?Payment
    {
        $id = $payment instanceof Payment ? $payment->getKey() : $payment;
        $current = Payment::find($id);

        if ($current === null || PaymentStatus::fromValue($current->status) === PaymentStatus::Succeeded || ! $current->provider_reference) {
            return $current;
        }

        $result = $this->gateway->checkStatus((string) $current->provider_reference);

        /** @var array{0: Payment, 1: ?object} $outcome */
        $outcome = DB::transaction(fn () => $this->applyResult((int) $id, $result));
        [$fresh, $event] = $outcome;

        if ($event !== null) {
            event($event);
        }

        return $fresh;
    }

    /** Marque « expired » un paiement resté sans réponse trop longtemps. */
    public function expire(Payment $payment): Payment
    {
        $event = null;

        $fresh = DB::transaction(function () use ($payment, &$event) {
            $p = Payment::whereKey($payment->getKey())->lockForUpdate()->first();

            if ($p !== null && PaymentStatus::fromValue($p->status) === PaymentStatus::Pending) {
                $p->forceFill(['status' => PaymentStatus::Expired->value, 'failed_at' => now(), 'failure_reason' => 'expired_unpaid'])->save();
                $event = new PaymentFailed($p, 'expired_unpaid');
            }

            return $p ?? $payment;
        });

        if ($event !== null) {
            event($event);
        }

        return $fresh;
    }

    /** @return array{0: Payment, 1: ?object} */
    private function applyResult(int $id, GatewayStatusResult $result): array
    {
        $p = Payment::whereKey($id)->lockForUpdate()->first();
        $current = PaymentStatus::fromValue($p->status);

        if ($current === PaymentStatus::Succeeded || $current === null) {
            return [$p, null];
        }

        if ($result->status === PaymentStatus::Succeeded) {
            $amountOk = (int) $p->amount === $result->amount
                && strtoupper((string) $p->currency) === strtoupper($result->currency);

            if ($current === PaymentStatus::Pending && $amountOk) {
                $p->forceFill([
                    'status' => PaymentStatus::Succeeded->value,
                    'paid_at' => $this->parseDate($result->paymentDate) ?? now(),
                    'payment_method' => $result->paymentMethod,
                    'failure_reason' => null,
                    'gateway_payload' => json_encode($result->raw),
                ])->save();

                return [$p, new PaymentSucceeded($p)];
            }

            // Argent reçu mais situation anormale : jamais de succès automatique, revue manuelle.
            if ($current->canTransitionTo(PaymentStatus::NeedsReview)) {
                $reason = $current === PaymentStatus::Pending ? 'amount_mismatch' : 'paid_after_'.$current->value;
                $p->forceFill([
                    'status' => PaymentStatus::NeedsReview->value,
                    'failure_reason' => $reason,
                    'payment_method' => $result->paymentMethod,
                    'gateway_payload' => json_encode($result->raw),
                ])->save();
                Log::alert('payments.needs_review', ['payment_id' => $p->getKey(), 'reason' => $reason, 'expected' => (int) $p->amount, 'received' => $result->amount]);
            }

            return [$p, null];
        }

        if ($result->status === PaymentStatus::Failed && $current === PaymentStatus::Pending) {
            $p->forceFill([
                'status' => PaymentStatus::Failed->value,
                'failed_at' => now(),
                'failure_reason' => 'refused',
                'gateway_payload' => json_encode($result->raw),
            ])->save();

            return [$p, new PaymentFailed($p, 'refused')];
        }

        return [$p, null];
    }

    private function startAttempt(Payment $payment): void
    {
        $attempt = ((int) $payment->attempts) + 1;
        // Référence alphanumérique unique par tentative (CinetPay exige un identifiant unique).
        $prefix = $this->gateway instanceof SimulatedPaymentGateway ? Payment::SIMULATED_PREFIX : 'IA';
        $reference = sprintf('%s%dT%d%s', $prefix, $payment->getKey(), $attempt, strtoupper(Str::random(4)));

        $payment->forceFill([
            'attempts' => $attempt,
            'provider_reference' => $reference,
            'status' => PaymentStatus::Pending->value,
            'failure_reason' => null,
            'failed_at' => null,
            'next_retry_at' => null,
        ])->save();

        try {
            $result = $this->gateway->initiate(new PaymentIntent(
                reference: $reference,
                amount: (int) $payment->amount,
                currency: (string) $payment->currency,
                description: (string) ($payment->description ?? 'Paiement ImmoAfrica'),
                metadata: (string) $payment->getKey(),
            ));

            $payment->forceFill(['payment_url' => $result->paymentUrl])->save();
        } catch (PaymentGatewayException $e) {
            $this->markInitiationFailed($payment, $e);
        }
    }

    private function markInitiationFailed(Payment $payment, PaymentGatewayException $e): void
    {
        $backoff = (array) config('cinetpay.retry.backoff_minutes', [2, 10, 30, 120, 720]);
        $max = (int) config('cinetpay.retry.max_attempts', 5);
        $attempts = (int) $payment->attempts;
        $canRetry = $e->retryable && $attempts < $max;

        $payment->forceFill([
            'status' => PaymentStatus::Failed->value,
            'failed_at' => now(),
            'failure_reason' => $e->retryable ? 'gateway_unavailable' : 'gateway_rejected',
            'next_retry_at' => $canRetry ? now()->addMinutes((int) ($backoff[$attempts - 1] ?? end($backoff))) : null,
        ])->save();

        Log::warning('payments.initiation_failed', [
            'payment_id' => $payment->getKey(),
            'retryable' => $e->retryable,
            'gateway_code' => $e->gatewayCode,
            'message' => $e->getMessage(),
        ]);
    }

    private function parseDate(?string $date): ?Carbon
    {
        if ($date === null) {
            return null;
        }

        try {
            return Carbon::parse($date);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string, mixed> $payload */
    private function logWebhook(array $payload, ?string $ip, ?string $reference, mixed $paymentId, bool $signatureValid, bool $tokenPresent, string $outcome): void
    {
        if (isset($payload['cel_phone_num']) && is_scalar($payload['cel_phone_num'])) {
            $phone = (string) $payload['cel_phone_num'];
            $payload['cel_phone_num'] = str_repeat('*', max(strlen($phone) - 3, 0)).substr($phone, -3);
        }

        PaymentWebhookLog::create([
            'provider' => 'cinetpay',
            'provider_reference' => $reference,
            'payment_id' => $paymentId,
            'signature_valid' => $signatureValid,
            'token_present' => $tokenPresent,
            'outcome' => $outcome,
            'ip' => $ip,
            'payload' => $payload,
        ]);
    }
}
