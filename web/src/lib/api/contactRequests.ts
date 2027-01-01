import { apiRequest } from "./client";

export type ContactStatus = "to_call" | "called" | "visit" | "won" | "lost";

/** Étapes du suivi d'un client, dans l'ordre. */
export const CONTACT_STATUSES: { value: ContactStatus; label: string; tone: string }[] = [
  { value: "to_call", label: "À rappeler", tone: "bg-terracotta-tint text-terracotta-ink" },
  { value: "called", label: "Rappelé", tone: "bg-ocre-tint text-ocre-ink" },
  { value: "visit", label: "Visite prévue", tone: "bg-indigo-tint text-indigo" },
  { value: "won", label: "Loué", tone: "bg-forest-tint text-forest-ink" },
  { value: "lost", label: "Pas intéressé", tone: "bg-sand text-sand-ink" },
];

export type ContactFilter = "open" | "closed" | "all";

export interface ContactRequestItem {
  id: number;
  name: string;
  phone: string;
  message: string | null;
  created_at: string;
  handled_at: string | null;
  status: ContactStatus;
  note: string | null;
  listing: { id: number; title: string | null; city: string | null } | null;
}

export async function getContactRequests(filter: ContactFilter): Promise<{ items: ContactRequestItem[]; total: number }> {
  const page = await apiRequest<{ items?: ContactRequestItem[]; meta?: { total?: number } }>(
    `/admin/contact-requests?per_page=100&status=${filter}`,
  );
  if (!Array.isArray(page?.items)) throw new Error("La liste des demandes reçue est invalide.");
  return { items: page.items, total: page.meta?.total ?? page.items.length };
}

export function markContactRequestHandled(id: number): Promise<unknown> {
  return apiRequest(`/admin/contact-requests/${id}/handled`, "POST");
}

export function updateContactRequest(id: number, changes: { status?: ContactStatus; note?: string | null }): Promise<unknown> {
  return apiRequest(`/admin/contact-requests/${id}`, "PUT", changes);
}
