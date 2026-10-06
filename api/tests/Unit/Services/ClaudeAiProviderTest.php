<?php

declare(strict_types=1);

use App\Services\AI\ClaudeAiProvider;
use Illuminate\Support\Facades\Http;

$schema = [
    'type' => 'object',
    'properties' => [
        'intent' => ['type' => 'string', 'enum' => ['price', 'availability', 'address', 'out_of_script']],
        'confidence' => ['type' => 'number'],
    ],
    'required' => ['intent', 'confidence'],
];

it('sends a tool_choice-forced request and parses the tool_use input', function () use ($schema) {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'content' => [
                ['type' => 'tool_use', 'id' => 'toolu_test', 'name' => 'extract', 'input' => ['intent' => 'price', 'confidence' => 0.95]],
            ],
            'stop_reason' => 'tool_use',
        ], 200),
    ]);

    $provider = new ClaudeAiProvider(apiKey: 'test-key', model: 'claude-haiku-4-5-20251001');

    $result = $provider->extractStructured('Tu classes une question.', "C'est combien le loyer ?", $schema);

    expect($result)->toBe(['intent' => 'price', 'confidence' => 0.95]);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.anthropic.com/v1/messages'
            && $request['model'] === 'claude-haiku-4-5-20251001'
            && $request['tool_choice'] === ['type' => 'tool', 'name' => 'extract']
            && $request->hasHeader('x-api-key', 'test-key');
    });
});

it('throws when the API responds with a non-success status', function () use ($schema) {
    Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'rate limited'], 429)]);

    $provider = new ClaudeAiProvider(apiKey: 'test-key');

    expect(fn () => $provider->extractStructured('sys', 'msg', $schema))
        ->toThrow(RuntimeException::class);
});

it('throws when the response has no tool_use block', function () use ($schema) {
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => 'Je préfère répondre en texte libre.']],
        ], 200),
    ]);

    $provider = new ClaudeAiProvider(apiKey: 'test-key');

    expect(fn () => $provider->extractStructured('sys', 'msg', $schema))
        ->toThrow(RuntimeException::class);
});
