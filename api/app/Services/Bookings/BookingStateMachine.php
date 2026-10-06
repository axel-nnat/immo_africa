<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class BookingStateMachine
{
    public function canTransition(BookingStatus $from, BookingStatus $to, ?User $actor = null): bool
    {
        $allowedTransitions = match ($from) {
            BookingStatus::Requested => [BookingStatus::Preauthorized, BookingStatus::PaymentFailed, BookingStatus::Cancelled],
            BookingStatus::Preauthorized => [
                BookingStatus::Accepted,
                BookingStatus::PaymentFailed,
                BookingStatus::Declined,
                BookingStatus::AutoDeclined,
                BookingStatus::Cancelled,
            ],
            BookingStatus::Accepted => [BookingStatus::Completed, BookingStatus::Cancelled],
            BookingStatus::PaymentFailed,
            BookingStatus::Declined,
            BookingStatus::AutoDeclined,
            BookingStatus::Cancelled,
            BookingStatus::Completed => [],
        };

        if (! in_array($to, $allowedTransitions, true)) {
            return false;
        }

        return ! ($from === BookingStatus::Accepted
            && $to === BookingStatus::Cancelled
            && $actor?->role !== 'admin');
    }

    /**
     * @param  array<string, mixed>  $metadata
     *
     * @throws InvalidBookingTransitionException
     */
    public function transition(
        Booking $booking,
        BookingStatus $to,
        ?User $actor = null,
        array $metadata = [],
    ): Booking {
        return DB::transaction(function () use ($booking, $to, $actor, $metadata): Booking {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());
            $from = BookingStatus::from((string) $lockedBooking->getRawOriginal('status'));

            if (! $this->canTransition($from, $to, $actor)) {
                throw new InvalidBookingTransitionException((int) $lockedBooking->getKey(), $from, $to);
            }

            $timestampColumn = match ($to) {
                BookingStatus::Preauthorized => 'preauthorized_at',
                BookingStatus::Accepted => 'accepted_at',
                BookingStatus::PaymentFailed => 'payment_failed_at',
                BookingStatus::Declined => 'declined_at',
                BookingStatus::AutoDeclined => 'auto_declined_at',
                BookingStatus::Cancelled => 'cancelled_at',
                BookingStatus::Completed => 'completed_at',
                BookingStatus::Requested => null,
            };

            $lockedBooking->status = $to;
            if ($timestampColumn !== null) {
                $lockedBooking->{$timestampColumn} = now();
            }
            if ($to === BookingStatus::Preauthorized) {
                $lockedBooking->response_due_at = now()->addHours((int) $lockedBooking->response_hours);
            }
            if (in_array($to, [BookingStatus::Accepted, BookingStatus::Declined, BookingStatus::AutoDeclined], true)) {
                $lockedBooking->owner_responded_at = now();
            }
            $lockedBooking->save();

            BookingStatusHistory::query()->create([
                'booking_id' => $lockedBooking->getKey(),
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_id' => $actor?->getKey(),
                'metadata' => $metadata === [] ? null : $metadata,
            ]);

            return $lockedBooking->refresh();
        });
    }
}
