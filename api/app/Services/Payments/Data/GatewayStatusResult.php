<?php

namespace App\Services\Payments\Data;

use App\Enums\PaymentStatus;

final readonly class GatewayStatusResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        // Pending, Succeeded ou Failed uniquement : jamais d'autre valeur issue de la passerelle.
        public PaymentStatus $status,
        public int $amount,
        public string $currency,
        public ?string $paymentMethod = null,
        public ?string $operatorId = null,
        public ?string $paymentDate = null,
        public string $code = '',
        public array $raw = [],
    ) {}
}
