import type { SiteSettings } from "@/lib/siteSettings";
import { apiRequest } from "./client";

export interface DailyStat {
  day: string;
  views: number;
  visitors: number;
  contacts: number;
}

export interface SiteStats {
  days: number;
  totals: {
    visitors: number;
    previous_visitors: number;
    today_visitors: number;
    views: number;
    whatsapp_clicks: number;
    phone_clicks: number;
    contact_requests: number;
  };
  daily: DailyStat[];
  pages: { path: string; title: string | null; views: number; visitors: number }[];
  clicks: { kind: string | null; label: string | null; target: string | null; clicks: number }[];
  sources: { name: string | null; visitors: number }[];
  devices: { name: string | null; visitors: number }[];
}

export interface TeamMember {
  id: number;
  name: string | null;
  phone: string;
  created_at: string | null;
  is_me: boolean;
  is_main: boolean;
}

export async function getSiteStats(days: number): Promise<SiteStats> {
  const stats = await apiRequest<SiteStats>(`/admin/stats?days=${days}`);
  if (!stats || !Array.isArray(stats.daily)) throw new Error("Les statistiques reçues sont invalides.");
  return stats;
}

export async function saveSiteSettings(values: Partial<SiteSettings>): Promise<SiteSettings> {
  const saved = await apiRequest<SiteSettings>("/admin/site-settings", "PUT", values);
  // Le site affiche aussitôt les nouvelles coordonnées.
  await fetch("/api/site-settings", { method: "POST" }).catch(() => null);
  return saved;
}

export async function getTeam(): Promise<TeamMember[]> {
  const result = await apiRequest<{ items?: TeamMember[] }>("/admin/team");
  if (!Array.isArray(result?.items)) throw new Error("La liste de l’équipe reçue est invalide.");
  return result.items;
}

export function addTeamMember(member: { name: string; phone: string; password: string }): Promise<unknown> {
  return apiRequest("/admin/team", "POST", member);
}

export function removeTeamMember(id: number): Promise<unknown> {
  return apiRequest(`/admin/team/${id}`, "DELETE");
}

export function changeAdminPassword(values: { current_password: string; password: string; password_confirmation: string }): Promise<unknown> {
  return apiRequest("/admin/password", "PUT", values);
}

export interface NotificationState {
  telegram_configured: boolean;
  telegram_linked: boolean;
}

export async function getNotificationState(): Promise<NotificationState> {
  return apiRequest<NotificationState>("/admin/notifications");
}

export function saveTelegramToken(token: string): Promise<NotificationState> {
  return apiRequest<NotificationState>("/admin/notifications", "PUT", { telegram_token: token });
}

export function testTelegram(): Promise<NotificationState> {
  return apiRequest<NotificationState>("/admin/notifications/test", "POST");
}

export function disableTelegram(): Promise<NotificationState> {
  return apiRequest<NotificationState>("/admin/notifications", "DELETE");
}
