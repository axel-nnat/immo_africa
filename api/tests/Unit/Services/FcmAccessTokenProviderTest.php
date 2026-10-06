<?php

declare(strict_types=1);

use App\Services\Notifications\FcmAccessTokenProvider;
use Illuminate\Support\Facades\Http;

function immoafricaWriteThrowawayServiceAccount(): string
{
    $keyPair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($keyPair, $privateKeyPem);

    $path = sys_get_temp_dir().'/fcm-test-credentials-'.uniqid().'.json';
    file_put_contents($path, json_encode([
        'client_email' => 'test-bot@immoafrica-test.iam.gserviceaccount.com',
        'private_key' => $privateKeyPem,
    ]));

    return $path;
}

it('throws a clear error when no credentials path is configured', function () {
    config(['services.fcm.credentials_path' => null]);

    expect(fn () => (new FcmAccessTokenProvider())->token())->toThrow(RuntimeException::class);
});

it('signs a well-formed JWT and exchanges it for an access token', function () {
    $path = immoafricaWriteThrowawayServiceAccount();
    config(['services.fcm.credentials_path' => $path]);

    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'fake-token-123', 'expires_in' => 3600], 200),
    ]);

    $token = (new FcmAccessTokenProvider())->token();

    expect($token)->toBe('fake-token-123');

    Http::assertSent(function ($request) {
        $assertion = $request['assertion'] ?? null;

        return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
            && is_string($assertion)
            // header.claims.signature : trois segments base64url séparés par des points.
            && count(explode('.', $assertion)) === 3;
    });

    @unlink($path);
});

it('caches the token and does not re-request within the expiry window', function () {
    $path = immoafricaWriteThrowawayServiceAccount();
    config(['services.fcm.credentials_path' => $path]);

    Http::fake([
        'oauth2.googleapis.com/*' => Http::sequence()
            ->push(['access_token' => 'first-token', 'expires_in' => 3600], 200)
            ->push(['access_token' => 'second-token', 'expires_in' => 3600], 200),
    ]);

    $provider = new FcmAccessTokenProvider();

    expect($provider->token())->toBe('first-token')
        ->and($provider->token())->toBe('first-token');

    Http::assertSentCount(1);

    @unlink($path);
});

it('throws when the OAuth2 exchange fails', function () {
    $path = immoafricaWriteThrowawayServiceAccount();
    config(['services.fcm.credentials_path' => $path]);

    Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_grant'], 400)]);

    expect(fn () => (new FcmAccessTokenProvider())->token())->toThrow(RuntimeException::class);

    @unlink($path);
});
