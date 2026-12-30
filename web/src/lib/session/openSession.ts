import type { SessionUser } from "@/lib/session/types";

/** Le navigateur vient d'obtenir un jeton de l'API : le serveur du site le range en cookie httpOnly. */
export async function openSession(token: string): Promise<SessionUser> {
  const response = await fetch("/api/session", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ token }),
  });
  const body = (await response.json().catch(() => null)) as { user?: SessionUser; message?: string } | null;
  if (!response.ok || !body?.user) throw new Error(body?.message ?? "La connexion a échoué. Réessayez.");
  return body.user;
}
