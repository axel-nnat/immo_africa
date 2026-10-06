<?php

declare(strict_types=1);

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\Notifications\FcmAccessTokenProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\FakePushNotification;

uses(RefreshDatabase::class);

it('logs the payload for each registered device token with the default log driver', function () {
    config(['services.push.driver' => 'log']);
    Log::spy();

    $user = User::factory()->create();
    DeviceToken::factory()->create(['user_id' => $user->id, 'token' => 'token-one']);
    DeviceToken::factory()->create(['user_id' => $user->id, 'token' => 'token-two']);

    $user->notify(new FakePushNotification(['title' => 'Titre', 'body' => 'Corps']));

    Log::shouldHaveReceived('info')
        ->with('push (log driver)', Mockery::on(fn ($ctx) => $ctx['token'] === 'token-one'))
        ->once();
    Log::shouldHaveReceived('info')
        ->with('push (log driver)', Mockery::on(fn ($ctx) => $ctx['token'] === 'token-two'))
        ->once();
});

it('does nothing when the notification returns a null payload', function () {
    Log::spy();

    $user = User::factory()->create();
    DeviceToken::factory()->create(['user_id' => $user->id]);

    $user->notify(new FakePushNotification(null));

    Log::shouldNotHaveReceived('info');
});

it('does nothing when the user has no registered device tokens', function () {
    Log::spy();

    $user = User::factory()->create();

    $user->notify(new FakePushNotification(['title' => 'Titre', 'body' => 'Corps']));

    Log::shouldNotHaveReceived('info');
});

it('calls the FCM v1 endpoint with a bearer token when the driver is fcm', function () {
    config(['services.push.driver' => 'fcm', 'services.fcm.project_id' => 'immoafrica-test']);
    Http::fake(['fcm.googleapis.com/*' => Http::response(['name' => 'projects/immoafrica-test/messages/1'], 200)]);

    $user = User::factory()->create();
    DeviceToken::factory()->create(['user_id' => $user->id, 'token' => 'fcm-token']);

    $fakeTokens = new class extends FcmAccessTokenProvider
    {
        public function token(): string
        {
            return 'fake-access-token';
        }
    };
    
    app()->instance(FcmAccessTokenProvider::class, $fakeTokens);

    $user->notify(new FakePushNotification(['title' => 'Titre', 'body' => 'Corps', 'data' => ['k' => 'v']]));

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'immoafrica-test')
            && $request->hasHeader('Authorization', 'Bearer fake-access-token')
            && $request['message']['token'] === 'fcm-token'
            && $request['message']['notification']['title'] === 'Titre';
    });
});
