<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\Message;
use App\Models\Partner;
use App\Models\RentPayment;
use App\Models\SavedSearch;
use App\Notifications\Contracts\CriticalNotification;
use App\Services\Notifications\SmsSegmentCounter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;
use LogicException;

final class NotificationAuditRegistry
{
    /**
     * @return array<class-string<Notification>, Notification>
     */
    public static function notifications(): array
    {
        $listing = self::model(Listing::class, ['title' => 'Appartement Bonamoussadi']);
        $lease = self::model(Lease::class);
        $lease->setRelation('listing', $listing);
        $rentPayment = self::model(RentPayment::class, [
            'rent_amount' => 185000,
            'due_date' => now()->addDays(3),
            'month_number' => 1,
        ]);
        $rentPayment->setRelation('lease', $lease);

        $booking = self::model(Booking::class, ['reference' => 'IA-2026-0001']);
        $conversation = self::model(Conversation::class);
        $message = self::model(Message::class, [
            'type' => Message::TYPE_TEXT,
            'content' => 'Bonjour, votre question a reçu une réponse.',
            'conversation_id' => 1,
        ]);
        $savedSearch = self::model(SavedSearch::class, ['name' => 'Appartement Douala']);
        $dispute = self::model(Dispute::class, ['id' => 1]);
        $partner = self::model(Partner::class, ['name' => 'Partenaire de démonstration']);

        return [
            BookingReviewReminderNotification::class => new BookingReviewReminderNotification($booking, 1),
            DisputeStatusChangedNotification::class => new DisputeStatusChangedNotification($dispute, 'in_progress'),
            PartnerAssignedNotification::class => new PartnerAssignedNotification($partner),
            HumanHandoffNeededNotification::class => new HumanHandoffNeededNotification($conversation),
            LatePaymentAlertNotification::class => new LatePaymentAlertNotification($rentPayment),
            ListingModerationDecisionNotification::class => new ListingModerationDecisionNotification(
                1,
                'Appartement Bonamoussadi',
                'approved',
                'Votre annonce est en ligne.',
            ),
            ModerationSlaAlertNotification::class => new ModerationSlaAlertNotification(1, 'warning', 30),
            NewMessageNotification::class => new NewMessageNotification($message),
            OtpCodeNotification::class => new OtpCodeNotification('123456', 5),
            RentReminderNotification::class => new RentReminderNotification($rentPayment),
            SavedSearchAlertNotification::class => new SavedSearchAlertNotification($savedSearch, 1, []),
        ];
    }

    /**
     * @return list<array{class: class-string<Notification>, channels: list<class-string>, critical: bool, sms: bool, encoding: string|null, segments: int|null}>
     */
    public static function audit(): array
    {
        $counter = app(SmsSegmentCounter::class);
        $notifiable = new \stdClass;
        $rows = [];

        foreach (self::notifications() as $class => $notification) {
            if (! method_exists($notification, 'via')) {
                throw new LogicException(sprintf('Notification %s has no via() method.', $class));
            }

            $channels = $notification->via($notifiable);
            if (! is_array($channels)) {
                throw new LogicException(sprintf('Notification %s returned an invalid channel list.', $class));
            }
            $channels = array_map(static function (mixed $channel) use ($class): string {
                if (! is_string($channel)) {
                    throw new LogicException(sprintf('Notification %s returned a non-string channel.', $class));
                }

                return $channel;
            }, $channels);
            $hasSms = method_exists($notification, 'toSms');
            $smsAudit = $hasSms ? $counter->analyze($notification->toSms($notifiable)) : null;

            $rows[] = [
                'class' => $class,
                'channels' => $channels,
                'critical' => $notification instanceof CriticalNotification,
                'sms' => $hasSms,
                'encoding' => $smsAudit['encoding'] ?? null,
                'segments' => $smsAudit['segments'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @param  array<string, mixed>  $attributes
     * @return TModel
     */
    private static function model(string $class, array $attributes = []): Model
    {
        $model = new $class;
        $model->forceFill($attributes);

        return $model;
    }
}
