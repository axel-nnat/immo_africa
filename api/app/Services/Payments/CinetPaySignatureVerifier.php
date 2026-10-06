<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\SignatureVerifier;

/**
 * Recalcule le token HMAC-SHA256 des notifications CinetPay à partir de la
 * clé secrète et compare en temps constant. Sans clé ou sans token : refus.
 */
final class CinetPaySignatureVerifier implements SignatureVerifier
{
    /** @param list<string> $fields Ordre des champs concaténés (config/cinetpay.php) */
    public function __construct(
        private readonly string $secret,
        private readonly array $fields,
    ) {}

    public function verify(array $payload, ?string $token): bool
    {
        $token = trim((string) $token);

        if ($this->secret === '' || $token === '' || $this->fields === []) {
            return false;
        }

        return hash_equals($this->sign($payload), strtolower($token));
    }

    /** @param array<string, mixed> $payload */
    public function sign(array $payload): string
    {
        $data = '';
        foreach ($this->fields as $field) {
            $value = $payload[$field] ?? '';
            $data .= is_scalar($value) ? (string) $value : '';
        }

        return strtolower(hash_hmac('sha256', $data, $this->secret));
    }
}
