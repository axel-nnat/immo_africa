<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Support\FakeWhatsAppNotification;

uses(RefreshDatabase::class);

it('logs the message to the recipient phone number when the notification provides one', function () {
    Log::spy();

    $user = User::factory()->create(['phone' => '+237690000099']);

    $user->notify(new FakeWhatsAppNotification('Bonjour depuis ImmoAfrica'));

    Log::shouldHaveReceived('info')
        ->with('whatsapp (mock)', [
            'to' => '+237690000099',
            'message' => 'Bonjour depuis ImmoAfrica',
        ])
        ->once();
});

it('does nothing when the notification returns a null message', function () {
    Log::spy();

    $user = User::factory()->create();

    $user->notify(new FakeWhatsAppNotification(null));

    Log::shouldNotHaveReceived('info');
});
