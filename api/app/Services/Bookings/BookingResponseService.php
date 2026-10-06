<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Contracts\PreauthorizationGateway;
use App\Enums\BookingStatus;
use App\Enums\PreauthorizationStatus;
use App\Exceptions\BookingUnavailableException;
use App\Models\Booking;
use App\Models\BookingPreauthorization;
use App\Models\User;

final class BookingResponseService
{
    public function __construct(
        private readonly PreauthorizationGateway $gateway,
        private readonly BookingStateMachine $stateMachine,
    ) {}

    public function respond(Booking $booking, User $owner, bool $accept): Booking
    {
        if ($booking->status !== BookingStatus::Preauthorized) {
            throw new BookingUnavailableException('La réservation n’est plus en attente de réponse.');
        }

        if ($booking->response_due_at === null || now()->greaterThanOrEqualTo($booking->response_due_at)) {
            $this->voidPreauthorization($booking);
            $this->stateMachine->transition($booking, BookingStatus::AutoDeclined);

            throw new BookingUnavailableException('Le délai de réponse est dépassé ; la réservation a été refusée automatiquement.');
        }

        $preauthorization = BookingPreauthorization::query()
            ->where('booking_id', $booking->getKey())
            ->first();

        if ($preauthorization === null || $preauthorization->status !== PreauthorizationStatus::Confirmed) {
            throw new BookingUnavailableException('La préautorisation n’est pas confirmée.');
        }

        if ($accept) {
            if (! $this->gateway->capture($preauthorization->reference, (int) $booking->total_amount)) {
                $this->stateMachine->transition($booking, BookingStatus::PaymentFailed);
                $preauthorization->update(['status' => PreauthorizationStatus::VoidFailed]);

                throw new BookingUnavailableException('La capture simulée a échoué ; la réservation n’a pas été acceptée.');
            }

            $preauthorization->update([
                'status' => PreauthorizationStatus::Captured,
                'captured_at' => now(),
            ]);

            return $this->stateMachine->transition($booking, BookingStatus::Accepted, $owner);
        }

        $this->voidPreauthorization($booking);

        return $this->stateMachine->transition($booking, BookingStatus::Declined, $owner);
    }

    public function cancel(Booking $booking, User $actor): Booking
    {
        if ($booking->status === BookingStatus::Accepted && $actor->role === 'admin') {
            return $this->stateMachine->transition($booking, BookingStatus::Cancelled, $actor);
        }

        if (! in_array($booking->status, [BookingStatus::Requested, BookingStatus::Preauthorized], true)) {
            throw new BookingUnavailableException('Cette réservation ne peut plus être annulée par ce parcours.');
        }

        $this->voidPreauthorization($booking);

        return $this->stateMachine->transition($booking, BookingStatus::Cancelled, $actor);
    }

    public function voidPreauthorization(Booking $booking): bool
    {
        $preauthorization = BookingPreauthorization::query()
            ->where('booking_id', $booking->getKey())
            ->first();

        if ($preauthorization === null
            || in_array($preauthorization->status, [
                PreauthorizationStatus::Voided,
                PreauthorizationStatus::Captured,
            ], true)) {
            return true;
        }

        $voided = $this->gateway->void($preauthorization->reference);
        $preauthorization->update([
            'status' => $voided ? PreauthorizationStatus::Voided : PreauthorizationStatus::VoidFailed,
            'voided_at' => $voided ? now() : null,
            'last_checked_at' => now(),
        ]);

        return $voided;
    }
}
