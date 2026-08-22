<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['immoafrica.otp.cache_store' => 'array']);
    Notification::fake();
});

it('envoie un code pour un numéro camerounais valide', function () {
    $this->postJson('/api/v1/auth/request-otp', ['phone' => '+237690000010'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('errors', null);
});

it('rejette un numéro mal formé', function () {
    $this->postJson('/api/v1/auth/request-otp', ['phone' => '0690000011'])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('bloque au-delà de 3 demandes par minute pour le même numéro (Tome III 6.1)', function () {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/v1/auth/request-otp', ['phone' => '+237690000012'])->assertOk();
    }

    $this->postJson('/api/v1/auth/request-otp', ['phone' => '+237690000012'])
        ->assertStatus(429);
});
