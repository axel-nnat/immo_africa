/**
 * Relais Cloudflare d'ImmoAfrica.
 *
 * Des opérateurs camerounais bloquent les adresses IP de Render (*.onrender.com).
 * Ce Worker répond depuis le réseau de Cloudflare, qui n'est pas bloqué, et
 * transmet chaque requête au site hébergé sur Render.
 *
 * Variables : ORIGIN_URL (adresse Render, dans wrangler.toml) et PROXY_KEY
 * (secret partagé avec Render, pour transmettre l'adresse IP du visiteur).
 */
export default {
  async fetch(request, env) {
    const incoming = new URL(request.url);
    const origin = new URL(env.ORIGIN_URL);
    const target = new URL(incoming.pathname + incoming.search, origin);

    const headers = new Headers(request.headers);
    // L'hôte est celui de Render ; le site apprend sa vraie adresse publique par ces en-têtes.
    headers.delete("host");
    headers.set("X-Forwarded-Host", incoming.host);
    headers.set("X-Forwarded-Proto", "https");

    // Adresse du visiteur, signée par la clé partagée. Jamais celle qu'un visiteur enverrait lui-même.
    headers.delete("X-Immo-Client-IP");
    headers.delete("X-Immo-Proxy-Key");
    const visitorIp = request.headers.get("CF-Connecting-IP");
    if (visitorIp && env.PROXY_KEY) {
      headers.set("X-Immo-Client-IP", visitorIp);
      headers.set("X-Immo-Proxy-Key", env.PROXY_KEY);
    }

    const hasBody = !["GET", "HEAD"].includes(request.method);
    const response = await fetch(target, {
      method: request.method,
      headers,
      body: hasBody ? request.body : undefined,
      redirect: "manual",
    });

    // Une redirection vers l'adresse Render doit rester sur l'adresse du relais.
    const result = new Response(response.body, response);
    const location = result.headers.get("Location");
    if (location && location.startsWith(origin.origin)) {
      result.headers.set("Location", incoming.origin + location.slice(origin.origin.length));
    }
    return result;
  },
};
