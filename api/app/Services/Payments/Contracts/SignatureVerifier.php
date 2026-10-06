<?php

namespace App\Services\Payments\Contracts;

interface SignatureVerifier
{
    /** @param array<string, mixed> $payload */
    public function verify(array $payload, ?string $token): bool;
}
