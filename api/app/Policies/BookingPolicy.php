<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'seeker';
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->role === 'admin'
            || (int) $user->getKey() === (int) $booking->seeker_id
            || (int) $user->getKey() === (int) $booking->listing->owner_id;
    }

    public function respond(User $user, Booking $booking): bool
    {
        return in_array($user->role, ['owner', 'agent'], true)
            && (int) $user->getKey() === (int) $booking->listing->owner_id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return (int) $user->getKey() === (int) $booking->seeker_id
            || (int) $user->getKey() === (int) $booking->listing->owner_id
            || $user->role === 'admin';
    }

    public function verifyQr(User $user, Booking $booking): bool
    {
        return in_array($user->role, ['owner', 'agent'], true)
            && (int) $user->getKey() === (int) $booking->listing->owner_id;
    }
}
