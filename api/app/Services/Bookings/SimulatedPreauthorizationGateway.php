<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Contracts\PreauthorizationGateway;
use App\Data\PreauthorizationResult;
use App\Enums\PreauthorizationStatus;
use App\Models\Booking;
use Illuminate\Support\Str;
use LogicException;

final class SimulatedPreauthorizationGateway implements PreauthorizationGateway
{
    public function authorize(Booking $booking): PreauthorizationResult
    {
        return new PreauthorizationResult(
            $this->configuredStatus(),
            'SIM-'.Str::upper(Str::random(16)),
        );
    }

    public function checkStatus(string $reference): PreauthorizationResult
    {
        return new PreauthorizationResult($this->configuredStatus(), $reference);
    }

    public function capture(string $reference, int $amount): bool
    {
        return config('bookings.simulated_capture_succeeds', true) === true;
    }

    public function void(string $reference): bool
    {
        return config('bookings.simulated_void_succeeds', true) === true;
    }

    private function configuredStatus(): PreauthorizationStatus
    {
        $status = PreauthorizationStatus::tryFrom(
            (string) config('bookings.simulated_authorization_result', 'confirmed'),
        );

        if (! in_array($status, [
            PreauthorizationStatus::Pending,
            PreauthorizationStatus::Confirmed,
            PreauthorizationStatus::Declined,
        ], true)) {
            throw new LogicException('Le résultat de simulation de préautorisation est invalide.');
        }

        return $status;
    }
}
