<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Notifications\Contracts\SmsDuplicateExempt;
use Illuminate\Notifications\Notification;

final class NotificationChannelResolver
{
    /**
     * @param  array<int, class-string>  $channels
     * @return array<int, class-string>
     */
    public static function resolve(Notification $notification, array $channels): array
    {
        if (config('notifications.sms_duplicate.enabled', true)
            || ! $notification instanceof CriticalNotification
            || $notification instanceof SmsDuplicateExempt
        ) {
            return $channels;
        }

        return array_values(array_filter(
            $channels,
            static fn (string $channel): bool => $channel !== SmsChannel::class,
        ));
    }
}
