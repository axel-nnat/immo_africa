<?php

namespace App\Services\AI;

use App\Contracts\AiProviderContract;

class ConversationAdvisorService
{
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'city' => ['type' => 'string'],
            'neighborhood' => ['type' => 'string'],
            'budget_fcfa' => ['type' => 'integer'],
            'amenities' => ['type' => 'array', 'items' => ['type' => 'string']],
            'usage_class' => ['type' => 'string'],
            'people_count' => ['type' => 'integer'],
        ],
        'required' => ['city', 'neighborhood', 'budget_fcfa', 'amenities', 'usage_class', 'people_count'],
    ];

    public function __construct(private readonly AiProviderContract $provider) {}

    /** @return array{criteria: array<string, mixed>, explanation: string, fallback: bool} */
    public function advise(string $message): array
    {
        $prompt = 'Extrais uniquement les critères immobiliers en JSON. Ne force jamais une correspondance.';
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $result = $this->provider->extractStructured($prompt, $message, self::SCHEMA);

                return ['criteria' => $this->normalize($result), 'explanation' => 'Critères extraits de la demande ; les correspondances partielles seront signalées.', 'fallback' => false];
            } catch (\RuntimeException) {
                continue;
            }
        }

        return ['criteria' => $this->fallback($message), 'explanation' => 'Le conseiller automatique est indisponible : critères partiels extraits avec prudence, sans correspondance forcée.', 'fallback' => true];
    }

    private function normalize(array $result): array
    {
        return [
            'city' => isset($result['city']) && is_string($result['city']) ? $result['city'] : null,
            'neighborhood' => isset($result['neighborhood']) && is_string($result['neighborhood']) ? $result['neighborhood'] : null,
            'budget_fcfa' => isset($result['budget_fcfa']) ? (int) $result['budget_fcfa'] : null,
            'amenities' => is_array($result['amenities'] ?? null) ? array_values(array_filter($result['amenities'], 'is_string')) : [],
            'usage_class' => isset($result['usage_class']) && is_string($result['usage_class']) ? $result['usage_class'] : null,
            'people_count' => isset($result['people_count']) ? (int) $result['people_count'] : null,
        ];
    }

    private function fallback(string $message): array
    {
        preg_match('/(\d[\d\s]*)\s*(?:fcfa|f|k\b)/iu', $message, $budget);
        $amount = isset($budget[1]) ? (int) str_replace([' ', "\u{00a0}"], '', $budget[1]) : null;
        if (isset($budget[0]) && str_ends_with(strtolower(trim($budget[0])), 'k')) {
            $amount *= 1000;
        }

        return $this->normalize([
            'city' => preg_match('/douala|yaound[eé]/iu', $message, $city) ? $city[0] : null,
            'neighborhood' => null,
            'budget_fcfa' => $amount,
            'amenities' => [],
            'usage_class' => preg_match('/bureau|commerce|professionnel/iu', $message) ? 'commercial' : 'residential',
            'people_count' => null,
        ]);
    }
}
