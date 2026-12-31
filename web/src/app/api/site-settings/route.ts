import { revalidateTag } from "next/cache";
import { SITE_SETTINGS_TAG } from "@/lib/siteSettings";
import { fetchUser, getSessionToken, isSameOrigin } from "@/lib/session/server";

/** Appelé après un changement dans Réglages : le site affiche aussitôt les nouvelles coordonnées. */
export async function POST(request: Request) {
  if (!isSameOrigin(request)) return Response.json({ message: "Requête refusée." }, { status: 403 });
  const token = await getSessionToken();
  const user = token ? await fetchUser(token).catch(() => null) : null;
  if (user?.role !== "admin") return Response.json({ message: "Réservé à l’équipe." }, { status: 403 });
  revalidateTag(SITE_SETTINGS_TAG, { expire: 0 });
  return Response.json({ ok: true });
}
