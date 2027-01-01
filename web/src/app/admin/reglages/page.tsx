import type { Metadata } from "next";
import { ContactSettingsForm, LogoutButton, PasswordForm, TeamManager } from "@/components/admin/AdminSettings";
import { TelegramSettings } from "@/components/admin/TelegramSettings";
import { apiFetch, requireUser } from "@/lib/session/server";
import { defaultSiteSettings, normalizeSiteSettings, type SiteSettings } from "@/lib/siteSettings";

export const metadata: Metadata = {
  title: "Réglages — ImmoAfrica",
  robots: { index: false, follow: false },
};

async function currentSettings(token: string): Promise<SiteSettings> {
  try {
    const response = await apiFetch("/site-settings", token);
    if (!response.ok) return defaultSiteSettings();
    return normalizeSiteSettings(((await response.json()) as { data?: unknown }).data);
  } catch {
    return defaultSiteSettings();
  }
}

export default async function AdminSettingsPage() {
  const { token } = await requireUser("/admin/reglages", ["admin"]);
  const settings = await currentSettings(token);
  return (
    <main className="mx-auto flex w-full max-w-[960px] flex-col gap-6 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Réglages</h1>
        <p className="text-ink-soft">Tout se règle ici : coordonnées du site, alertes, équipe et mot de passe.</p>
      </div>
      <ContactSettingsForm initial={settings} />
      <TelegramSettings />
      <TeamManager />
      <PasswordForm />
      <LogoutButton />
    </main>
  );
}
