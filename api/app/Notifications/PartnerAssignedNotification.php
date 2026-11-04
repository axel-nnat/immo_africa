<?php

namespace App\Notifications;

use App\Models\Partner;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Notification;

class PartnerAssignedNotification extends Notification
{
    public function __construct(private readonly Partner $partner) {}

    public function via(object $notifiable): array
    {
        return NotificationChannelResolver::resolve($this, [SmsChannel::class]);
    }

    public function toSms(object $notifiable): string
    {
        return sprintf('ImmoAfrica : le partenaire « %s » a été rattaché à votre dossier.', $this->partner->name);
    }
}
