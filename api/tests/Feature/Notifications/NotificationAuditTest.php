<?php

declare(strict_types=1);

use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\Contracts\CriticalNotification;
use App\Notifications\Contracts\SmsDuplicateExempt;
use App\Notifications\NotificationAuditRegistry;
use App\Services\Notifications\SmsSegmentCounter;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Notifications\Notification;

it('requires an explicit factory for every concrete notification class', function () {
    $root = app_path('Notifications').DIRECTORY_SEPARATOR;
    $discovered = [];

    foreach (app(Filesystem::class)->allFiles(app_path('Notifications')) as $file) {
        $relative = substr($file->getPathname(), strlen($root), -4);
        $class = 'App\\Notifications\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);

        if (! class_exists($class)) {
            continue;
        }

        $reflection = new ReflectionClass($class);
        if (! $reflection->isAbstract() && $reflection->isSubclassOf(Notification::class)) {
            $discovered[] = $class;
        }
    }

    $registered = array_keys(NotificationAuditRegistry::notifications());
    sort($discovered);
    sort($registered);

    expect($registered)->toBe($discovered, 'enregistre-la dans le test-garde');
});

it('declares existing channels and respects the critical SMS duplicate switch', function () {
    $notifiable = new stdClass;

    foreach (NotificationAuditRegistry::notifications() as $notification) {
        config(['notifications.sms_duplicate.enabled' => true]);
        $activeChannels = $notification->via($notifiable);

        foreach ($activeChannels as $channel) {
            expect(class_exists($channel))->toBeTrue();
        }

        if ($notification instanceof CriticalNotification) {
            expect($activeChannels)->toContain(SmsChannel::class);
        }

        config(['notifications.sms_duplicate.enabled' => false]);
        $disabledChannels = $notification->via($notifiable);

        if ($notification instanceof CriticalNotification && ! $notification instanceof SmsDuplicateExempt) {
            expect($disabledChannels)->not->toContain(SmsChannel::class);
        } else {
            expect($disabledChannels)->toBe($activeChannels);
        }

        foreach ([PushChannel::class, WhatsAppChannel::class] as $channel) {
            expect(in_array($channel, $disabledChannels, true))
                ->toBe(in_array($channel, $activeChannels, true));
        }
    }
});

it('keeps every critical notification SMS within one segment', function () {
    $counter = app(SmsSegmentCounter::class);
    $notifiable = new stdClass;

    foreach (NotificationAuditRegistry::notifications() as $notification) {
        if ($notification instanceof CriticalNotification) {
            expect(method_exists($notification, 'toSms'))->toBeTrue()
                ->and($counter->countSegments($notification->toSms($notifiable)))->toBe(1);
        }
    }
});
