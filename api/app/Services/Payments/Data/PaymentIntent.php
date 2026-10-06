<?php

namespace App\Services\Payments\Data;

final readonly class PaymentIntent
{
    public function __construct(
        public string $reference,
        public int $amount,
        public string $currency,
        public string $description,
        public ?string $notifyUrl = null,
        public ?string $returnUrl = null,
        public ?string $customerName = null,
        public ?string $customerPhone = null,
        public ?string $metadata = null,
    ) {}
}
