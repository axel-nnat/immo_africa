<?php

test('le endpoint /api/v1/ping respecte le format JSON standard', function () {
    $response = $this->getJson('/api/v1/ping');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'pong',
        ])
        ->assertJsonStructure([
            'success', 'message', 'data' => ['status', 'app'], 'errors',
        ]);

    expect($response->json('errors'))->toBeNull();
    expect($response->json('data.status'))->toBe('ok');
});

test('une route API inexistante renvoie une erreur 404 au format JSON standard', function () {
    $response = $this->getJson('/api/v1/route-qui-nexiste-pas');

    $response->assertNotFound()
        ->assertJson([
            'success' => false,
        ])
        ->assertJsonStructure(['success', 'message', 'data', 'errors']);

    expect($response->json('data'))->toBeNull();
});
