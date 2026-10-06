<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Notification;

/**
 * Notification minimale utilisée uniquement pour tester WhatsAppChannel
 * en isolation.
 */
class FakeWhatsAppNotification extends Notification
{
    public function __construct(private readonly ?string $message)
    {
    }

    public function via($notifiable): array
    {
        return [WhatsAppChannel::class];
    }

    public function toWhatsApp($notifiable): ?string
    {
        return $this->message;
    }
}
