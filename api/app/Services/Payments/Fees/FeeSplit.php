<?php

namespace App\Services\Payments\Fees;

final readonly class FeeSplit
{
    public function __construct(public int $tenantShare, public int $ownerShare) {}
}
