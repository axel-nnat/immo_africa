<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le site est servi au Cameroun par un relais Cloudflare (deploy/cloudflare) :
 * sans lui, des opérateurs bloquent les adresses de Render. Toutes les requêtes
 * arrivent alors avec l'adresse du relais, ce qui fausserait les limites par
 * adresse IP (connexion, formulaire « Être rappelé »).
 *
 * Le relais transmet l'adresse du visiteur dans X-Immo-Client-IP, avec une clé
 * partagée (PROXY_KEY). L'adresse n'est retenue que si la clé est la bonne :
 * un visiteur ne peut pas se faire passer pour quelqu'un d'autre.
 */
final class TrustLaunchRelay
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('immoafrica.relay_key');
        $sent = (string) $request->headers->get('X-Immo-Proxy-Key', '');
        $ip = trim((string) $request->headers->get('X-Immo-Client-IP', ''));

        if ($key !== '' && $sent !== '' && hash_equals($key, $sent)
            && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            $request->server->set('REMOTE_ADDR', $ip);
        }

        // Ces en-têtes ne servent qu'ici : on ne les laisse pas traîner plus loin.
        $request->headers->remove('X-Immo-Proxy-Key');
        $request->headers->remove('X-Immo-Client-IP');

        return $next($request);
    }
}
