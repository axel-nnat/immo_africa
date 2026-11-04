<?php

namespace App\Notifications;

use App\Models\Dispute;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Notification;

class DisputeStatusChangedNotification extends Notification
{
    public function __construct(
        private readonly Dispute $dispute,
        private readonly string $status,
    ) {}

    public function via(object $notifiable): array
    {
        return NotificationChannelResolver::resolve($this, [SmsChannel::class]);
    }

    public function toSms(object $notifiable): string
    {
        return sprintf(
            'ImmoAfrica : le litige #%d est désormais « %s ». Consultez votre dossier dans l’application.',
            $this->dispute->id,
            $this->status,
        );
    }
}
