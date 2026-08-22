<?php

namespace App\Services\Otp;

interface SmsProviderContract
{
    public function send(string $phoneNumber, string $message): void;
}
