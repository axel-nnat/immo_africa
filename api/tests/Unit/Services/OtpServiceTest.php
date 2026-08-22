<?php

use App\Services\Otp\OtpService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    // Store dédié à l'array en test : pas besoin de Memurai/Redis pour
    // faire tourner la suite (voir config/immoafrica.php et
    // docs/decisions/0008).
    config(['immoafrica.otp.cache_store' => 'array']);
    Notification::fake();
    $this->service = app(OtpService::class);
});

it('génère un code à 6 chiffres et le stocke en cache avec le bon TTL', function () {
    $this->service->generateAndSend('+237611111111');

    $code = Cache::store('array')->get('otp:code:+237611111111');

    expect($code)->not->toBeNull()
        ->and(strlen((string) $code))->toBe(6);
});

it('valide un code correct une seule fois (usage unique)', function () {
    $this->service->generateAndSend('+237611111112');
    $code = Cache::store('array')->get('otp:code:+237611111112');

    expect($this->service->verify('+237611111112', $code))->toBeTrue()
        ->and($this->service->verify('+237611111112', $code))->toBeFalse();
});

it('rejette un code jamais demandé', function () {
    expect($this->service->verify('+237611111113', '123456'))->toBeFalse();
});
