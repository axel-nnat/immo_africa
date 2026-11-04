<?php

use App\Contracts\AiProviderContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('retourne des criteres structures et applique la classe d usage', function () {
    app()->bind(AiProviderContract::class, fn () => new class implements AiProviderContract
    {
        public function extractStructured(string $systemPrompt, string $userMessage, array $jsonSchema): array
        {
            return [
                'city' => 'Douala',
                'neighborhood' => 'Bonamoussadi',
                'budget_fcfa' => 250000,
                'amenities' => ['parking'],
                'usage_class' => 'residential',
                'people_count' => 3,
            ];
        }
    });

    $this->actingAs(User::factory()->create(['role' => 'seeker']))
        ->postJson('/api/v1/advisor/advise', ['message' => 'Je cherche un appartement à Douala'])
        ->assertOk()
        ->assertJsonPath('data.criteria.budget_fcfa', 250000)
        ->assertJsonPath('data.criteria.usage_class', 'residential')
        ->assertJsonPath('data.criteria.people_count', 3)
        ->assertJsonPath('data.fallback', false);
});

it('fournit un repli honnete quand le fournisseur est indisponible', function () {
    app()->bind(AiProviderContract::class, fn () => new class implements AiProviderContract
    {
        public function extractStructured(string $systemPrompt, string $userMessage, array $jsonSchema): array
        {
            throw new RuntimeException('timeout');
        }
    });

    $this->actingAs(User::factory()->create(['role' => 'seeker']))
        ->postJson('/api/v1/advisor/advise', ['message' => 'bureau à Douala pour 250k'])
        ->assertOk()
        ->assertJsonPath('data.criteria.budget_fcfa', 250000)
        ->assertJsonPath('data.criteria.usage_class', 'commercial')
        ->assertJsonPath('data.fallback', true);
});
