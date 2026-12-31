import { contactWhatsapp } from "@/lib/launch";

/** Coordonnées et réseaux affichés sur le site, modifiables dans Administration › Réglages. */
export interface SiteSettings {
  contact_whatsapp: string | null;
  contact_phone: string | null;
  contact_email: string | null;
  facebook_url: string | null;
  instagram_url: string | null;
  tiktok_url: string | null;
}

export const SITE_SETTINGS_TAG = "site-settings";

/** Valeurs de secours : le numéro donné à l'hébergeur (CONTACT_WHATSAPP ou ADMIN_PHONE). */
export function defaultSiteSettings(): SiteSettings {
  const whatsapp = contactWhatsapp();
  return {
    contact_whatsapp: whatsapp,
    contact_phone: whatsapp,
    contact_email: null,
    facebook_url: null,
    instagram_url: null,
    tiktok_url: null,
  };
}

function text(value: unknown): string | null {
  return typeof value === "string" && value.trim() !== "" ? value.trim() : null;
}

function httpsUrl(value: unknown): string | null {
  const url = text(value);
  return url && url.startsWith("https://") ? url : null;
}

/** Ne garde que des valeurs sûres : numéros au bon format, liens en https. */
export function normalizeSiteSettings(raw: unknown, fallback: SiteSettings = defaultSiteSettings()): SiteSettings {
  const data = typeof raw === "object" && raw !== null ? (raw as Record<string, unknown>) : {};
  const whatsapp = contactWhatsapp(text(data.contact_whatsapp) ?? "") ?? fallback.contact_whatsapp;
  return {
    contact_whatsapp: whatsapp,
    contact_phone: contactWhatsapp(text(data.contact_phone) ?? "") ?? whatsapp,
    contact_email: text(data.contact_email) && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(data.contact_email).trim()) ? String(data.contact_email).trim() : null,
    facebook_url: httpsUrl(data.facebook_url),
    instagram_url: httpsUrl(data.instagram_url),
    tiktok_url: httpsUrl(data.tiktok_url),
  };
}
