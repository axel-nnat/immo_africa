<?php

namespace App\Services\Payments\Data;

final readonly class GatewayInitResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public string $paymentUrl,
        public string $paymentToken,
        public array $raw = [],
    ) {}
}
