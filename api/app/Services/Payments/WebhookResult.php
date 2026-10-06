<?php

namespace App\Services\Payments;

final readonly class WebhookResult
{
    private function __construct(public string $outcome, public int $httpStatus) {}

    public static function accepted(): self
    {
        return new self('accepted', 200);
    }

    public static function duplicate(): self
    {
        return new self('ignored_duplicate', 200);
    }

    public static function rejectedSignature(): self
    {
        return new self('rejected_signature', 403);
    }

    public static function unknownPayment(): self
    {
        return new self('unknown_payment', 404);
    }
}
