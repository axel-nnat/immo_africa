<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class ListingModerationConflict extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $conflictCode = null,
    ) {
        parent::__construct($message);
    }
}
