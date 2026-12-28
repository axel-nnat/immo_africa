<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use LogicException;

final class BookingQrTokenService
{
    public function issue(Booking $booking): string
    {
        if ($booking->status !== BookingStatus::Accepted || $booking->reference === null) {
            throw new LogicException('Un QR de réservation ne peut être émis que pour une réservation acceptée.');
        }

        $token = $this->sign($booking->reference);
        $booking->forceFill(['qr_code_token' => $token])->save();

        return $token;
    }

    public function resolve(string $token): ?Booking
    {
        // Sans appareil photo, le propriétaire tape la référence que le client lui montre.
        if (preg_match('/^IA-[A-Z0-9]{12}$/i', $token) === 1) {
            $booking = Booking::query()->where('reference', strtoupper($token))->first();

            return $booking?->status === BookingStatus::Accepted ? $booking : null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== 'v1' || $parts[1] === '') {
            return null;
        }

        $expected = $this->signature($parts[0].'.'.$parts[1]);
        if (! hash_equals($expected, $parts[2])) {
            return null;
        }

        $booking = Booking::query()->where('reference', $parts[1])->first();

        return $booking?->status === BookingStatus::Accepted ? $booking : null;
    }

    private function sign(string $reference): string
    {
        $payload = 'v1.'.$reference;

        return $payload.'.'.$this->signature($payload);
    }

    private function signature(string $payload): string
    {
        $key = config('bookings.qr_key');
        if (! is_string($key) || $key === '') {
            throw new LogicException('BOOKING_QR_KEY doit être configurée pour émettre ou vérifier les QR de réservation.');
        }

        return rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, $key, true)), '+/', '-_'), '=');
    }
}
