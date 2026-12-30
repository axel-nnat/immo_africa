import { apiRequest } from "./client";

export interface ContactRequestItem {
  id: number;
  name: string;
  phone: string;
  message: string | null;
  created_at: string;
  handled_at: string | null;
  listing: { id: number; title: string | null; city: string | null } | null;
}

export async function getContactRequests(all: boolean): Promise<{ items: ContactRequestItem[]; total: number }> {
  const page = await apiRequest<{ items?: ContactRequestItem[]; meta?: { total?: number } }>(
    `/admin/contact-requests?per_page=100${all ? "&status=all" : ""}`,
  );
  if (!Array.isArray(page?.items)) throw new Error("La liste des demandes reçue est invalide.");
  return { items: page.items, total: page.meta?.total ?? page.items.length };
}

export function markContactRequestHandled(id: number): Promise<unknown> {
  return apiRequest(`/admin/contact-requests/${id}/handled`, "POST");
}
