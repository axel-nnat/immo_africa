<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ModerationSlaAlertNotification extends Notification implements CriticalNotification, ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $listingId,
        private readonly string $state,
        private readonly int $minutes,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return NotificationChannelResolver::resolve($this, [SmsChannel::class, PushChannel::class]);
    }

    public function toSms(object $notifiable): string
    {
        $message = $this->state === 'breached'
            ? "delai depasse ({$this->minutes} min)"
            : "echeance dans {$this->minutes} min";

        return sprintf('ImmoAfrica : annonce #%d, %s.', $this->listingId, $message);
    }

    /**
     * @return array{title: string, body: string, data: array<string, string>}
     */
    public function toPush(object $notifiable): array
    {
        return [
            'title' => 'Alerte délai de modération',
            'body' => $this->toSms($notifiable),
            'data' => [
                'listing_id' => (string) $this->listingId,
                'state' => $this->state,
                'minutes' => (string) $this->minutes,
            ],
        ];
    }
}
