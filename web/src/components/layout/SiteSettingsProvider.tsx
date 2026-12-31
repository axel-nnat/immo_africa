"use client";

import { createContext, useContext, type ReactNode } from "react";
import { whatsappLink } from "@/lib/launch";
import { defaultSiteSettings, type SiteSettings } from "@/lib/siteSettings";

const SiteSettingsContext = createContext<SiteSettings | null>(null);

export function SiteSettingsProvider({ value, children }: { value: SiteSettings; children: ReactNode }) {
  return <SiteSettingsContext value={value}>{children}</SiteSettingsContext>;
}

/** Coordonnées de l'équipe, avec un lien WhatsApp prêt à l'emploi. */
export function useContact() {
  const settings = useContext(SiteSettingsContext) ?? defaultSiteSettings();
  return {
    ...settings,
    whatsappLink: (message: string) => (settings.contact_whatsapp ? whatsappLink(message, settings.contact_whatsapp) : null),
  };
}
