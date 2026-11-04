<?php

it('expose la version publique de la posture d’intermédiaire de confiance', function () {
    $response = $this->getJson('/api/v1/legal/intermediary');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.slug', 'intermediary-of-trust')
        ->assertJsonPath('data.version', '2026-11-03')
        ->assertJsonPath('data.title', 'ImmoAfrica, intermédiaire de confiance');

    expect($response->json('data.body'))->toContain('n’est pas partie au bail')
        ->and($response->json('data.clauses'))->toHaveCount(4);
});
