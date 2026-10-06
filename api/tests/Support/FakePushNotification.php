<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Notifications\Channels\PushChannel;
use Illuminate\Notifications\Notification;

/**
 * Notification minimale utilisée uniquement pour tester PushChannel en
 * isolation, sans dépendre de NewMessageNotification ou
 * HumanHandoffNeededNotification.
 */
class FakePushNotification extends Notification
{
    public function __construct(private readonly ?array $payload)
    {
    }

    public function via($notifiable): array
    {
        return [PushChannel::class];
    }

    public function toPush($notifiable): ?array
    {
        return $this->payload;
    }
}
