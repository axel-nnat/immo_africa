<?php

namespace App\Services\Verification;

final readonly class OcrResult
{
    public function __construct(
        public bool $successful,
        public ?string $extractedCniNumber = null,
        public float $confidence = 0.0,
    ) {}
}
