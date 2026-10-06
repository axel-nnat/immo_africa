<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\AiProviderContract;
use Illuminate\Support\Facades\Http;

/**
 * Réservé à tests/Integration/AI/FaqBotGeminiIntegrationTest.php
 * (@group ai-integration) — jamais utilisé en production, où
 * ClaudeAiProvider reste le fournisseur par défaut (AI_PROVIDER=claude).
 *
 * Formes de champs REST vérifiées par recherche le 17/09/2026 plutôt que
 * reconstruites de mémoire : `system_instruction` en snake_case au
 * niveau racine, mais `generationConfig`/`responseMimeType`/
 * `responseSchema` en camelCase — c'est bien ce que l'API REST accepte,
 * même si ça semble incohérent à l'œil. Le nom du modèle est
 * volontairement configurable : le paysage des modèles Gemini a changé
 * plusieurs fois rien qu'en 2026 (3.5 → 3.6 → 3.8), un modèle qui
 * fonctionne aujourd'hui peut être renommé demain.
 */
class GeminiAiProvider implements AiProviderContract
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gemini-3.6-flash',
    ) {
    }

    public function extractStructured(string $systemPrompt, string $userMessage, array $jsonSchema): array
    {
        $response = Http::withHeaders([
            'x-goog-api-key' => $this->apiKey,
            'content-type' => 'application/json',
        ])->timeout(20)->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent",
            [
                'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $userMessage]]],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => $this->toGeminiSchema($jsonSchema),
                ],
            ],
        );

        if ($response->failed()) {
            throw new \RuntimeException('Appel API Gemini échoué : HTTP '.$response->status().' — '.$response->body());
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (! is_string($text)) {
            throw new \RuntimeException('Réponse Gemini sans texte JSON exploitable.');
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            throw new \RuntimeException('Réponse Gemini non conforme au JSON attendu : '.$text);
        }

        return $decoded;
    }

    /**
     * Le contrat interne du projet utilise le JSON Schema standard (type
     * en minuscules, ex. "object", "string"). L'API Gemini attend des
     * noms de type en MAJUSCULES ("OBJECT", "STRING"...) — conversion
     * minimale, suffisante pour le schéma plat utilisé par FaqBotService.
     */
    private function toGeminiSchema(array $schema): array
    {
        if (isset($schema['type'])) {
            $schema['type'] = strtoupper((string) $schema['type']);
        }

        if (isset($schema['properties']) && is_array($schema['properties'])) {
            foreach ($schema['properties'] as $key => $property) {
                if (isset($property['type'])) {
                    $schema['properties'][$key]['type'] = strtoupper((string) $property['type']);
                }
            }
        }

        return $schema;
    }
}
