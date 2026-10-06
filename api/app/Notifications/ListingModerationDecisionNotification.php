<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Services\Notifications\SmsSegmentCounter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ListingModerationDecisionNotification extends Notification implements CriticalNotification, ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $listingId,
        private readonly string $listingTitle,
        private readonly string $decision,
        private readonly string $message,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return NotificationChannelResolver::resolve($this, [SmsChannel::class, PushChannel::class]);
    }

    public function toSms(object $notifiable): string
    {
        $prefix = match ($this->decision) {
            'approved' => 'Votre annonce est approuvée et publiée',
            'rejected' => 'Votre annonce a été rejetée',
            'correction_requested' => 'Une correction est demandée pour votre annonce',
            default => 'Le statut de votre annonce a changé',
        };

        $message = sprintf('ImmoAfrica : %s - annonce %s. %s', $prefix, $this->listingTitle, $this->message);

        return app(SmsSegmentCounter::class)->truncateToSingleSegment($message);
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toPush(object $notifiable): array
    {
        return [
            'title' => 'Décision de modération',
            'body' => $this->toSms($notifiable),
            'data' => [
                'listing_id' => (string) $this->listingId,
                'decision' => $this->decision,
            ],
        ];
    }
}
