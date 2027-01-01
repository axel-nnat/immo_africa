<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Alertes de l'équipe sur Telegram (gratuit) : un robot créé avec @BotFather
 * envoie un message dès qu'un visiteur laisse son numéro. La clé du robot est
 * gardée chiffrée et n'est jamais renvoyée au navigateur.
 */
class TelegramNotifier
{
    public const TOKEN_PATTERN = '/^\d{6,12}:[A-Za-z0-9_-]{30,60}$/';

    public function token(): ?string
    {
        $encrypted = SiteSetting::get('telegram_token');
        if ($encrypted === null) {
            return null;
        }
        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    public function chatId(): ?string
    {
        return SiteSetting::get('telegram_chat_id');
    }

    public function saveToken(string $token): void
    {
        SiteSetting::put('telegram_token', Crypt::encryptString($token));
        SiteSetting::put('telegram_chat_id', null);
    }

    public function forget(): void
    {
        SiteSetting::put('telegram_token', null);
        SiteSetting::put('telegram_chat_id', null);
    }

    /**
     * Retrouve la conversation ouverte avec le robot (le message « /start »
     * envoyé par l'équipe) et la retient.
     */
    public function linkChat(): ?string
    {
        $token = $this->token();
        if ($token === null) {
            return null;
        }
        try {
            $updates = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getUpdates")->json('result');
        } catch (Throwable) {
            return null;
        }
        if (! is_array($updates)) {
            return null;
        }
        foreach (array_reverse($updates) as $update) {
            $chat = $update['message']['chat']['id'] ?? $update['my_chat_member']['chat']['id'] ?? null;
            if (is_int($chat) || (is_string($chat) && preg_match('/^-?\d+$/', $chat) === 1)) {
                SiteSetting::put('telegram_chat_id', (string) $chat);

                return (string) $chat;
            }
        }

        return null;
    }

    public function send(string $text): bool
    {
        $token = $this->token();
        $chat = $this->chatId();
        if ($token === null || $chat === null) {
            return false;
        }
        try {
            return Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chat,
                'text' => $text,
                'disable_web_page_preview' => true,
            ])->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
