<?php

use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['immoafrica.otp.cache_store' => 'array']);
    Notification::fake();
    $this->otp = app(OtpService::class);
});

function codeFor(string $phone): string
{
    return (string) Cache::store('array')->get("otp:code:{$phone}");
}

it('crée un compte au premier verify-otp réussi pour un numéro inconnu', function () {
    $this->otp->generateAndSend('+237690000001');

    $response = $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+237690000001',
        'code' => codeFor('+237690000001'),
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.is_new_account', true);

    $this->assertDatabaseHas('users', ['phone' => '+237690000001']);
});

it("connecte un compte existant au lieu d'en recréer un", function () {
    User::factory()->create(['phone' => '+237690000002', 'phone_verified_at' => now()]);

    $this->otp->generateAndSend('+237690000002');

    $response = $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+237690000002',
        'code' => codeFor('+237690000002'),
    ]);

    $response->assertOk()->assertJsonPath('data.is_new_account', false);
    expect(User::where('phone', '+237690000002')->count())->toBe(1);
});

it('rejette un mauvais code', function () {
    $this->otp->generateAndSend('+237690000003');

    $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+237690000003',
        'code' => '000000',
    ])->assertStatus(422)->assertJsonPath('success', false);
});

it('expire le code après 5 minutes (Tome II 1.3 : "valable cinq minutes")', function () {
    $this->otp->generateAndSend('+237690000004');
    $code = codeFor('+237690000004');

    $this->travel(6)->minutes();

    $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+237690000004',
        'code' => $code,
    ])->assertStatus(422);
});

it('bloque après 3 tentatives échouées, même avec le bon code ensuite (Tome II 1.3 : "trois tentatives maximums")', function () {
    $this->otp->generateAndSend('+237690000005');
    $code = codeFor('+237690000005');

    foreach (range(1, 3) as $i) {
        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => '+237690000005',
            'code' => '000000',
        ])->assertStatus(422);
    }

    // Même le bon code ne passe plus : il faut redemander un OTP.
    $this->postJson('/api/v1/auth/verify-otp', [
        'phone' => '+237690000005',
        'code' => $code,
    ])->assertStatus(422);
});
