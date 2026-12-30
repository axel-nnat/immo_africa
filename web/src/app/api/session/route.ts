import { NextResponse } from "next/server";
import {
  apiFetch,
  fetchUser,
  getSessionToken,
  isSameOrigin,
  SESSION_COOKIE,
  sessionCookieOptions,
} from "@/lib/session/server";

const NO_STORE = { "Cache-Control": "no-store" };

function failure(message: string, status: number) {
  return NextResponse.json({ message }, { status, headers: NO_STORE });
}

export async function GET() {
  const token = await getSessionToken();
  if (!token) return NextResponse.json({ user: null }, { headers: NO_STORE });
  try {
    const user = await fetchUser(token);
    const response = NextResponse.json({ user }, { headers: NO_STORE });
    if (!user) response.cookies.delete(SESSION_COOKIE);
    return response;
  } catch {
    return failure("Le site ne répond pas pour le moment. Réessayez dans quelques instants.", 503);
  }
}

/** Le navigateur vient d'obtenir un jeton auprès de l'API ; on le vérifie puis on le range en cookie. */
export async function POST(request: Request) {
  if (!isSameOrigin(request)) return failure("Requête refusée.", 403);
  const body = (await request.json().catch(() => null)) as { token?: unknown } | null;
  const token = body?.token;
  if (typeof token !== "string" || !/^[\w|]{10,200}$/.test(token)) return failure("Jeton invalide.", 422);
  try {
    const user = await fetchUser(token);
    if (!user) return failure("Jeton invalide.", 401);
    const response = NextResponse.json({ user }, { headers: NO_STORE });
    response.cookies.set(SESSION_COOKIE, token, sessionCookieOptions(request));
    return response;
  } catch {
    return failure("Le site ne répond pas pour le moment. Réessayez dans quelques instants.", 503);
  }
}

export async function DELETE(request: Request) {
  if (!isSameOrigin(request)) return failure("Requête refusée.", 403);
  const token = await getSessionToken();
  if (token) {
    // L'utilisateur doit pouvoir se déconnecter même si l'API est en panne.
    await apiFetch("/auth/logout", token, { method: "POST" }).catch(() => null);
  }
  const response = NextResponse.json({ user: null }, { headers: NO_STORE });
  response.cookies.delete(SESSION_COOKIE);
  return response;
}
