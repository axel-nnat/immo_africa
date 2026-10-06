<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\AiProviderContract;
use Illuminate\Support\Facades\Http;

/**
 * Fournisseur de PRODUCTION (AI_PROVIDER=claude par défaut, voir
 * ChatServiceProvider::register()). tool_choice force Claude à toujours
 * appeler l'outil "extract" — c'est ce qui garantit une sortie JSON
 * conforme au schéma plutôt qu'un texte libre à reparser (Section C.3).
 */
class ClaudeAiProvider implements AiProviderContract
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'claude-haiku-4-5-20251001',
    ) {
    }

    public function extractStructured(string $systemPrompt, string $userMessage, array $jsonSchema): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(15)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 256,
            'system' => $systemPrompt,
            'messages' => [
                ['role' => 'user', 'content' => $userMessage],
            ],
            'tools' => [[
                'name' => 'extract',
                'description' => 'Retourne la classification structurée demandée.',
                'input_schema' => $jsonSchema,
            ]],
            'tool_choice' => ['type' => 'tool', 'name' => 'extract'],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Appel API Claude échoué : HTTP '.$response->status());
        }

        $toolUse = collect($response->json('content', []))->firstWhere('type', 'tool_use');

        if ($toolUse === null || ! isset($toolUse['input']) || ! is_array($toolUse['input'])) {
            throw new \RuntimeException('Réponse Claude sans bloc tool_use exploitable.');
        }

        return $toolUse['input'];
    }
}
