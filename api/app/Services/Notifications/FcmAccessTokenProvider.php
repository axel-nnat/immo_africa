<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Http;

/**
 * Étape 4, Lot 4C. FCM HTTP v1 exige OAuth2 (compte de service), pas une
 * simple clé API — contrairement à l'ancienne API FCM "legacy". Flux
 * JWT Bearer standard (RFC 7523), implémenté avec l'extension `openssl`
 * native de PHP plutôt qu'une dépendance composer supplémentaire (google/
 * apiclient) que je ne peux pas installer ni vérifier dans cet
 * environnement. Flux stable et documenté depuis des années côté Google —
 * contrairement au nommage des modèles Gemini, ceci n'a pas de raison de
 * changer.
 *
 * N'est sollicité que si PUSH_DRIVER=fcm (voir PushChannel) — le driver
 * par défaut ('log') ne l'appelle jamais et ne nécessite aucune
 * configuration.
 */
class FcmAccessTokenProvider
{
    private ?string $cachedToken = null;

    private int $expiresAt = 0;

    public function token(): string
    {
        if ($this->cachedToken !== null && time() < $this->expiresAt) {
            return $this->cachedToken;
        }

        $credentials = $this->loadCredentials();
        $now = time();

        $jwt = $this->buildSignedJwt($credentials, $now);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'Échec de l\'obtention du token OAuth2 FCM : HTTP '.$response->status(),
            );
        }

        $accessToken = $response->json('access_token');

        if (! is_string($accessToken)) {
            throw new \RuntimeException('Réponse OAuth2 FCM sans access_token exploitable.');
        }

        $this->cachedToken = $accessToken;
        // Marge de 60s pour ne jamais utiliser un token expiré de justesse.
        $this->expiresAt = $now + (int) $response->json('expires_in', 3600) - 60;

        return $this->cachedToken;
    }

    /**
     * @return array{client_email: string, private_key: string}
     */
    private function loadCredentials(): array
    {
        $path = config('services.fcm.credentials_path');

        if (! $path || ! is_string($path) || ! file_exists($path)) {
            throw new \RuntimeException(
                "FCM_CREDENTIALS_PATH n'est pas configuré ou introuvable. Télécharge la clé de "
                .'compte de service depuis la console Firebase (Paramètres du projet > Comptes de '
                .'service > Générer une nouvelle clé privée) et renseigne son chemin dans .env.',
            );
        }

        $credentials = json_decode((string) file_get_contents($path), true);

        if (! is_array($credentials) || ! isset($credentials['client_email'], $credentials['private_key'])) {
            throw new \RuntimeException('Fichier de compte de service FCM invalide ou incomplet.');
        }

        return $credentials;
    }

    /**
     * @param  array{client_email: string, private_key: string}  $credentials
     */
    private function buildSignedJwt(array $credentials, int $now): string
    {
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signatureInput = "{$header}.{$claims}";

        $signed = openssl_sign($signatureInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

        if (! $signed) {
            throw new \RuntimeException('Échec de la signature du JWT FCM — clé privée invalide.');
        }

        return $signatureInput.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
