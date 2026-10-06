<?php

declare(strict_types=1);

use App\Services\AI\GeminiAiProvider;
use Illuminate\Support\Facades\Http;

$schema = [
    'type' => 'object',
    'properties' => [
        'intent' => ['type' => 'string', 'enum' => ['price', 'availability', 'address', 'out_of_script']],
        'confidence' => ['type' => 'number'],
    ],
    'required' => ['intent', 'confidence'],
];

it('sends a responseSchema-constrained request and parses the JSON text back', function () use ($schema) {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => '{"intent": "address", "confidence": 0.88}']],
                    'role' => 'model',
                ],
                'finishReason' => 'STOP',
            ]],
        ], 200),
    ]);

    $provider = new GeminiAiProvider(apiKey: 'test-key', model: 'gemini-3.6-flash');

    $result = $provider->extractStructured('Tu classes une question.', "C'est où exactement ?", $schema);

    expect($result)->toBe(['intent' => 'address', 'confidence' => 0.88]);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'gemini-3.6-flash:generateContent')
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && $request['generationConfig']['responseMimeType'] === 'application/json'
            // Vérifie la conversion en MAJUSCULES du type exigée par l'API Gemini.
            && $request['generationConfig']['responseSchema']['type'] === 'OBJECT'
            && $request['generationConfig']['responseSchema']['properties']['intent']['type'] === 'STRING'
            && $request['system_instruction']['parts'][0]['text'] === 'Tu classes une question.';
    });
});

it('throws when the API responds with a non-success status', function () use ($schema) {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota exceeded'], 429)]);

    $provider = new GeminiAiProvider(apiKey: 'test-key');

    expect(fn () => $provider->extractStructured('sys', 'msg', $schema))
        ->toThrow(RuntimeException::class);
});

it('throws when the candidate text is not valid JSON', function () use ($schema) {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'ceci ne ressemble pas à du JSON']]]]],
        ], 200),
    ]);

    $provider = new GeminiAiProvider(apiKey: 'test-key');

    expect(fn () => $provider->extractStructured('sys', 'msg', $schema))
        ->toThrow(RuntimeException::class);
});
