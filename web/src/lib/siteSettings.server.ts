import { cache } from "react";
import { API_BASE_URL } from "@/lib/api";
import { defaultSiteSettings, normalizeSiteSettings, SITE_SETTINGS_TAG, type SiteSettings } from "@/lib/siteSettings";

/**
 * Lit les réglages du site (gardés 5 minutes, et rafraîchis tout de suite
 * quand l'équipe les modifie). Si l'API ne répond pas, le site garde le
 * numéro donné à l'hébergeur.
 */
export const getSiteSettings = cache(async (): Promise<SiteSettings> => {
  try {
    const response = await fetch(`${API_BASE_URL}/api/v1/site-settings`, {
      headers: { Accept: "application/json" },
      next: { revalidate: 300, tags: [SITE_SETTINGS_TAG] },
      signal: AbortSignal.timeout(5_000),
    });
    if (!response.ok) return defaultSiteSettings();
    const body = (await response.json()) as { data?: unknown };
    return normalizeSiteSettings(body.data);
  } catch {
    return defaultSiteSettings();
  }
});
