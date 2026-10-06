<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\PreauthorizationResult;
use App\Models\Booking;

interface PreauthorizationGateway
{
    public function authorize(Booking $booking): PreauthorizationResult;

    public function checkStatus(string $reference): PreauthorizationResult;

    public function capture(string $reference, int $amount): bool;

    public function void(string $reference): bool;
}
