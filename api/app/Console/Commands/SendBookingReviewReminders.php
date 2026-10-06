<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingReviewReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendBookingReviewReminders extends Command
{
    protected $signature = 'bookings:review-reminders';

    protected $description = 'Envoie les rappels d’avis à J+1 et J+3 après un séjour.';

    public function handle(): int
    {
        $sent = 0;
        $now = now((string) config('bookings.timezone', 'Africa/Douala'));

        Booking::query()
            ->with(['listing.owner', 'seeker'])
            ->where('status', BookingStatus::Completed->value)
            ->whereNotNull('completed_at')
            ->where('completed_at', '<=', $now->copy()->subDay())
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use ($now, &$sent): void {
                foreach ($bookings as $booking) {
                    if ($booking->completed_at === null) {
                        continue;
                    }

                    $daysElapsed = (int) $booking->completed_at->diffInDays($now);
                    foreach ([1, 3] as $day) {
                        if ($daysElapsed < $day) {
                            continue;
                        }

                        $participants = [
                            (int) $booking->seeker_id => $booking->seeker,
                            (int) $booking->listing->owner_id => $booking->listing->owner,
                        ];
                        foreach ($participants as $userId => $user) {
                            if ($user->phone === null
                                || $booking->reviews()->where('reviewer_id', $userId)->exists()
                                || DB::table('booking_review_reminders')
                                    ->where('booking_id', $booking->getKey())
                                    ->where('user_id', $userId)
                                    ->where('days_after_completion', $day)
                                    ->exists()) {
                                continue;
                            }

                            $user->notify(new BookingReviewReminderNotification($booking, $day));
                            DB::table('booking_review_reminders')->insert([
                                'booking_id' => $booking->getKey(),
                                'user_id' => $userId,
                                'days_after_completion' => $day,
                                'sent_at' => now(),
                            ]);
                            $sent++;
                        }
                    }
                }
            });

        $this->info("Rappels d’avis envoyés : {$sent}.");

        return self::SUCCESS;
    }
}
