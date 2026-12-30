import { apiFetch, getSessionToken, isSameOrigin } from "@/lib/session/server";

/**
 * Relais vers l'API pour les requêtes connectées : ajoute le jeton du cookie,
 * que le navigateur ne voit jamais.
 */
async function relay(request: Request, { params }: { params: Promise<{ path: string[] }> }) {
  if (request.method !== "GET" && !isSameOrigin(request)) {
    return Response.json({ message: "Requête refusée." }, { status: 403 });
  }
  const token = await getSessionToken();
  if (!token) return Response.json({ message: "Connectez-vous pour continuer." }, { status: 401 });

  const { path } = await params;
  if (path.some((segment) => segment === "." || segment === "..")) {
    return Response.json({ message: "Adresse invalide." }, { status: 400 });
  }
  const target = `/${path.map(encodeURIComponent).join("/")}${new URL(request.url).search}`;
  const sent: Record<string, string> = {};
  for (const name of ["Content-Type", "Idempotency-Key"]) {
    const value = request.headers.get(name);
    if (value) sent[name] = value;
  }
  const body = request.method === "GET" ? undefined : await request.arrayBuffer();

  let response: Response;
  try {
    response = await apiFetch(target, token, {
      method: request.method,
      body: body && body.byteLength > 0 ? body : undefined,
      headers: sent,
      // Une photo de téléphone sur une connexion mobile peut être longue à traiter.
      signal: AbortSignal.timeout(60_000),
    });
  } catch {
    return Response.json({ message: "Le site ne répond pas pour le moment. Réessayez dans quelques instants." }, { status: 503 });
  }
  // Nom du fichier pour les contrats et quittances à télécharger.
  const disposition = response.headers.get("content-disposition");
  return new Response(response.body, {
    status: response.status,
    headers: {
      "Content-Type": response.headers.get("content-type") ?? "application/json",
      "Cache-Control": "no-store",
      ...(disposition ? { "Content-Disposition": disposition } : {}),
    },
  });
}

export { relay as GET, relay as POST, relay as PUT, relay as PATCH, relay as DELETE };
