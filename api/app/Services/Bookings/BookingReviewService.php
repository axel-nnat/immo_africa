<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Enums\BookingStatus;
use App\Exceptions\BookingUnavailableException;
use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class BookingReviewService
{
    public function submit(Booking $booking, User $reviewer, int $rating, ?string $comment): Review
    {
        return DB::transaction(function () use ($booking, $reviewer, $rating, $comment): Review {
            $booking = Booking::query()->with('listing')->lockForUpdate()->findOrFail($booking->getKey());

            if ($booking->status !== BookingStatus::Completed) {
                throw new BookingUnavailableException('Un avis est possible uniquement après la fin du séjour.');
            }

            $ownerId = (int) $booking->listing->owner_id;
            $seekerId = (int) $booking->seeker_id;
            $reviewerId = (int) $reviewer->getKey();

            if ($reviewerId === $seekerId) {
                $revieweeId = $ownerId;
            } elseif ($reviewerId === $ownerId) {
                $revieweeId = $seekerId;
            } else {
                throw new BookingUnavailableException('Seuls les participants au séjour peuvent publier un avis.');
            }

            if (Review::query()->where('booking_id', $booking->getKey())->where('reviewer_id', $reviewerId)->exists()) {
                throw new BookingUnavailableException('Un avis a déjà été publié pour ce séjour.');
            }

            $review = Review::query()->create([
                'booking_id' => $booking->getKey(),
                'reviewer_id' => $reviewerId,
                'reviewee_id' => $revieweeId,
                'reviewable_type' => Booking::class,
                'reviewable_id' => $booking->getKey(),
                'rating' => $rating,
                'comment' => $comment,
            ]);

            if ($booking->reviews()->count() === 2) {
                $booking->forceFill(['mutual_review_completed_at' => now()])->save();
            }

            return $review;
        });
    }
}
