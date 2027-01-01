<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Réglage des alertes Telegram depuis la page Réglages.
 */
class NotificationSettingsController extends Controller
{
    public function __construct(private readonly TelegramNotifier $telegram) {}

    public function show(): JsonResponse
    {
        return ApiResponse::success($this->state());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'telegram_token' => ['required', 'string', 'regex:'.TelegramNotifier::TOKEN_PATTERN],
        ], [
            'telegram_token.required' => 'Collez la clé donnée par @BotFather.',
            'telegram_token.regex' => 'Cette clé ne ressemble pas à une clé de robot Telegram (123456789:ABC…).',
        ]);

        $this->telegram->saveToken(trim($data['telegram_token']));

        return ApiResponse::success($this->state(), 'Robot enregistré. Envoyez « /start » au robot sur Telegram, puis touchez « Tester ».');
    }

    public function test(): JsonResponse
    {
        if ($this->telegram->token() === null) {
            return ApiResponse::error('Enregistrez d’abord la clé du robot.', status: 422);
        }
        if ($this->telegram->chatId() === null && $this->telegram->linkChat() === null) {
            return ApiResponse::error('Le robot n’a pas encore reçu votre message. Ouvrez-le sur Telegram, envoyez « /start », puis réessayez.', status: 422);
        }
        if (! $this->telegram->send('✅ ImmoAfrica : les alertes fonctionnent. Vous serez prévenu ici à chaque nouvelle demande de rappel.')) {
            return ApiResponse::error('Telegram n’a pas accepté le message. Vérifiez la clé du robot.', status: 422);
        }

        return ApiResponse::success($this->state(), 'Message de test envoyé sur Telegram.');
    }

    public function destroy(): JsonResponse
    {
        $this->telegram->forget();

        return ApiResponse::success($this->state(), 'Alertes Telegram désactivées.');
    }

    /**
     * @return array{telegram_configured: bool, telegram_linked: bool}
     */
    private function state(): array
    {
        return [
            'telegram_configured' => $this->telegram->token() !== null,
            'telegram_linked' => $this->telegram->chatId() !== null,
        ];
    }
}
