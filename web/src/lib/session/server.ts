import { cookies, headers } from "next/headers";
import { redirect } from "next/navigation";
import { API_BASE_URL } from "@/lib/api";
import { LAUNCH_MODE } from "@/lib/launch";
import type { SessionUser, UserRole } from "./types";

export const SESSION_COOKIE = "immoafrica_session";
const THIRTY_DAYS = 30 * 24 * 60 * 60;

/**
 * Le jeton de l'API ne quitte jamais ce cookie httpOnly : aucun script de la
 * page ne peut le lire. `secure` suit le protocole réel, pour que le site
 * reste utilisable en http sur un poste de développement.
 */
export function sessionCookieOptions(request: Request) {
  const forwarded = request.headers.get("x-forwarded-proto")?.split(",")[0].trim();
  return {
    httpOnly: true,
    sameSite: "lax" as const,
    secure: (forwarded ?? new URL(request.url).protocol.replace(":", "")) === "https",
    path: "/",
    maxAge: THIRTY_DAYS,
  };
}

/** Refuse les écritures déclenchées depuis un autre site. */
export function isSameOrigin(request: Request): boolean {
  const origin = request.headers.get("origin");
  if (!origin) return false;
  const host = request.headers.get("x-forwarded-host") ?? request.headers.get("host");
  try {
    return new URL(origin).host === host;
  } catch {
    return false;
  }
}

export async function getSessionToken(): Promise<string | null> {
  return (await cookies()).get(SESSION_COOKIE)?.value ?? null;
}

/**
 * L'API limite certaines requêtes par adresse IP : on lui transmet celle du
 * visiteur, telle que reçue du proxy, au lieu de celle du serveur web.
 */
export async function apiFetch(path: string, token: string, init: RequestInit = {}): Promise<Response> {
  const forwardedFor = (await headers()).get("x-forwarded-for");
  return fetch(`${API_BASE_URL}/api/v1${path}`, {
    ...init,
    cache: "no-store",
    signal: init.signal ?? AbortSignal.timeout(10_000),
    headers: { Accept: "application/json", Authorization: `Bearer ${token}`,
      ...(forwardedFor ? { "X-Forwarded-For": forwardedFor } : {}),
      ...init.headers,
    },
  });
}

/** null = jeton refusé par l'API. Une panne de l'API lève une erreur, pour ne pas déconnecter à tort. */
export async function fetchUser(token: string): Promise<SessionUser | null> {
  const response = await apiFetch("/users/me", token);
  if (response.status === 401) return null;
  if (!response.ok) throw new Error(`Profil indisponible (HTTP ${response.status}).`);
  return ((await response.json()) as { data: SessionUser }).data;
}

/** À appeler en tête de chaque page privée. */
export async function requireUser(
  path: string,
  roles?: readonly UserRole[],
): Promise<{ user: SessionUser; token: string }> {
  const token = await getSessionToken();
  const user = token ? await fetchUser(token) : null;
  if (!token || !user || (roles && user.role === null)) {
    // Pages de l'équipe, et pendant le lancement toutes les pages de publication :
    // seule la connexion par mot de passe de l'administrateur est proposée.
    const staffOnly = roles !== undefined && (roles.every((role) => role === "admin") || (LAUNCH_MODE && roles.includes("admin")));
    redirect(`${staffOnly ? "/admin/connexion" : "/connexion"}?next=${encodeURIComponent(path)}`);
  }
  if (roles && !roles.includes(user.role as UserRole)) redirect("/acces-refuse");
  return { user, token };
}
