<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Contracts\NotificationChannelContract;
use App\Models\DeviceToken;
use App\Services\Notifications\FcmAccessTokenProvider;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Étape 4, Lot 4C. Requiert que la Notification expose une méthode
 * toPush($notifiable) retournant ['title' => ..., 'body' => ...,
 * 'data' => [...]] ou null (aucun envoi) — même convention que
 * toMail()/toSms() déjà établie sur ce projet.
 *
 * Interroge directement la table device_tokens plutôt qu'une relation
 * $user->deviceTokens() : évite de dépendre du contenu actuel de
 * User.php, que je n'ai jamais vu. Rien n'empêche d'ajouter cette
 * relation dans User.php plus tard pour un accès plus pratique ailleurs
 * — non requis pour que ce canal fonctionne.
 */
class PushChannel implements NotificationChannelContract
{
    public function __construct(private readonly FcmAccessTokenProvider $tokens) {}

    public function send(mixed $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toPush')) {
            return;
        }

        $payload = $notification->toPush($notifiable);

        if ($payload === null) {
            return;
        }

        $deviceTokens = DeviceToken::where('user_id', $notifiable->id)->pluck('token');

        if ($deviceTokens->isEmpty()) {
            return;
        }

        $driver = config('services.push.driver', 'log');

        foreach ($deviceTokens as $token) {
            match ($driver) {
                'fcm' => $this->sendViaFcm($token, $payload),
                default => Log::info('push (log driver)', ['token' => $token, 'payload' => $payload]),
            };
        }
    }

    /**
     * @param  array{title: string, body: string, data?: array<string, string>}  $payload
     */
    private function sendViaFcm(string $token, array $payload): void
    {
        $projectId = config('services.fcm.project_id');

        Http::withToken($this->tokens->token())
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $payload['title'],
                        'body' => $payload['body'],
                    ],
                    'data' => $payload['data'] ?? [],
                ],
            ]);
    }
}
