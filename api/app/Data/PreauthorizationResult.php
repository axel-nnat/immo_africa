<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PreauthorizationStatus;

final readonly class PreauthorizationResult
{
    public function __construct(
        public PreauthorizationStatus $status,
        public string $reference,
    ) {}
}
