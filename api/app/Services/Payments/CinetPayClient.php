<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Data\GatewayInitResult;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Data\PaymentIntent;
use App\Services\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Client REST CinetPay (API checkout v2 : /payment et /payment/check).
 * Les clés API ne sont jamais journalisées ni placées dans un message d'erreur.
 */
final class CinetPayClient implements PaymentGateway
{
    /** @param array<string, mixed> $config Contenu de config('cinetpay') */
    public function __construct(private readonly array $config) {}

    public function initiate(PaymentIntent $intent): GatewayInitResult
    {
        $this->assertValidAmount($intent->amount);

        $payload = array_filter([
            'apikey' => $this->config['api_key'] ?? null,
            'site_id' => $this->config['site_id'] ?? null,
            'transaction_id' => $intent->reference,
            'amount' => $intent->amount,
            'currency' => $intent->currency,
            'description' => $this->sanitizeDescription($intent->description),
            'notify_url' => $intent->notifyUrl ?? ($this->config['notify_url'] ?? null),
            'return_url' => $intent->returnUrl ?? ($this->config['return_url'] ?? null),
            'channels' => $this->config['channels'] ?? 'MOBILE_MONEY',
            'lang' => $this->config['language'] ?? 'fr',
            'customer_name' => $intent->customerName,
            'customer_phone_number' => $intent->customerPhone,
            'metadata' => $intent->metadata,
        ], static fn ($v) => $v !== null && $v !== '');

        $body = $this->post('/payment', $payload)->json() ?? [];
        $code = (string) ($body['code'] ?? '');
        $url = (string) ($body['data']['payment_url'] ?? '');

        if ($code !== '201' || $url === '') {
            throw PaymentGatewayException::rejected($code !== '' ? $code : 'inconnu', (string) ($body['message'] ?? 'réponse inattendue'));
        }

        return new GatewayInitResult(
            paymentUrl: $url,
            paymentToken: (string) ($body['data']['payment_token'] ?? ''),
            raw: $body,
        );
    }

    public function checkStatus(string $reference): GatewayStatusResult
    {
        $body = $this->post('/payment/check', [
            'apikey' => $this->config['api_key'] ?? null,
            'site_id' => $this->config['site_id'] ?? null,
            'transaction_id' => $reference,
        ])->json() ?? [];

        $data = is_array($body['data'] ?? null) ? $body['data'] : [];

        // Règle de prudence : seul « ACCEPTED » vaut succès, seul « REFUSED » vaut échec.
        // Tout le reste (attente client, code inconnu, transaction introuvable) reste « pending ».
        $status = match (strtoupper((string) ($data['status'] ?? ''))) {
            'ACCEPTED' => PaymentStatus::Succeeded,
            'REFUSED' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        $paymentDate = trim((string) ($data['payment_date'] ?? ''));

        return new GatewayStatusResult(
            status: $status,
            amount: (int) round((float) ($data['amount'] ?? 0)),
            currency: strtoupper((string) ($data['currency'] ?? '')),
            paymentMethod: isset($data['payment_method']) ? (string) $data['payment_method'] : null,
            operatorId: isset($data['operator_id']) ? (string) $data['operator_id'] : null,
            paymentDate: $paymentDate !== '' ? $paymentDate : null,
            code: (string) ($body['code'] ?? ''),
            raw: $body,
        );
    }

    private function assertValidAmount(int $amount): void
    {
        $multiple = max(1, (int) ($this->config['amount_multiple'] ?? 5));

        if ($amount <= 0 || $amount % $multiple !== 0) {
            throw PaymentGatewayException::invalidAmount($amount, $multiple);
        }
    }

    /** CinetPay déconseille les caractères spéciaux (# / $ _ &) dans la description. */
    private function sanitizeDescription(string $description): string
    {
        return trim(preg_replace('/[#\/$_&]+/', ' ', $description) ?? $description);
    }

    /** @param array<string, mixed> $payload */
    private function post(string $path, array $payload): Response
    {
        $url = rtrim((string) ($this->config['base_url'] ?? ''), '/').$path;

        try {
            $response = Http::timeout((int) ($this->config['timeout'] ?? 15))
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            throw PaymentGatewayException::unavailable('Connexion à CinetPay impossible.', $e);
        }

        if ($response->serverError()) {
            throw PaymentGatewayException::unavailable("CinetPay est momentanément indisponible (HTTP {$response->status()}).");
        }

        return $response;
    }
}
