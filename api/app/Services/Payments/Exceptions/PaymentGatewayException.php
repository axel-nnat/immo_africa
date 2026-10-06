<?php

namespace App\Services\Payments\Exceptions;

use RuntimeException;
use Throwable;

final class PaymentGatewayException extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly bool $retryable,
        public readonly ?string $gatewayCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** Panne réseau ou erreur 5xx : on peut réessayer plus tard. */
    public static function unavailable(string $message, ?Throwable $previous = null): self
    {
        return new self($message, true, null, $previous);
    }

    /** Refus explicite de la passerelle : inutile de réessayer à l'identique. */
    public static function rejected(string $code, string $message): self
    {
        return new self("CinetPay a refusé la requête ({$code} : {$message}).", false, $code);
    }

    public static function invalidAmount(int $amount, int $multiple): self
    {
        return new self("Montant invalide ({$amount} FCFA) : il doit être positif et multiple de {$multiple}.", false);
    }
}
