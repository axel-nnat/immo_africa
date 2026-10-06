<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\AiProviderContract;
use App\Models\Booking;
use App\Models\Message;
use App\Observers\BookingObserver;
use App\Observers\MessageObserver;
use App\Services\AI\ClaudeAiProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Étape 4. Provider dédié plutôt qu'un ajout à AppServiceProvider — dont
 * je n'ai pas le contenu actuel sous les yeux — pour ne rien risquer
 * d'écraser. ACTION MANUELLE (Lot 4A) : enregistrer cette classe dans
 * bootstrap/providers.php (voir le résumé de session). Aucune nouvelle
 * action manuelle pour les Lots 4B/4C : tout passe par ce même provider
 * déjà enregistré.
 *
 * Si bootstrap/app.php appelle déjà ->withBroadcasting(...) ailleurs,
 * retire l'appel à Broadcast::routes() ci-dessous pour éviter un double
 * enregistrement de la route /broadcasting/auth.
 *
 * Le binding AiProviderContract ne sert qu'au fil de messagerie normal
 * (FaqBotService résolu via le conteneur, donc via AI_PROVIDER). La
 * suite d'intégration @group ai-integration construit son propre
 * GeminiAiProvider explicitement, sans passer par ce binding — voir
 * tests/Integration/AI/FaqBotGeminiIntegrationTest.php.
 *
 * Limiteurs nommés (audit de la Grille d'évaluation, après le Lot 4C) :
 * POST /conversations/{id}/messages déclenche un appel au fournisseur IA
 * (payant) et potentiellement une SMS — un plafond dédié, plus strict que
 * le throttle générique de l'API s'il en existe un, est justifié. Ces
 * limiteurs viennent s'ajouter à tout throttle déjà en place, pas le
 * remplacer.
 */
class ChatServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiProviderContract::class, function () {
            return new ClaudeAiProvider(
                apiKey: (string) config('services.anthropic.api_key'),
                model: (string) config('services.anthropic.model', 'claude-haiku-4-5-20251001'),
            );
        });
    }

    public function boot(): void
    {
        Broadcast::routes(['middleware' => ['auth:sanctum']]);

        require_once base_path('routes/channels.php');

        Booking::observe(BookingObserver::class);
        Message::observe(MessageObserver::class);

        RateLimiter::for('messages', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('conversations', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
