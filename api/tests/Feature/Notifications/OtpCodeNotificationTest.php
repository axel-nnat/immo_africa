<?php

use App\Notifications\Channels\SmsChannel;
use App\Notifications\OtpCodeNotification;

it('declares only existing channel classes on the OTP notification', function () {
    $channels = (new OtpCodeNotification('123456', 5))->via(new stdClass);

    expect($channels)->toBe([SmsChannel::class]);

    foreach ($channels as $channel) {
        expect(class_exists($channel))->toBeTrue();
    }
});
