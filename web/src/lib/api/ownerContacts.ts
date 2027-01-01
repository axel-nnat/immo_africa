import { apiRequest } from "./client";

export interface OwnerContact {
  id: number;
  name: string;
  phone: string;
  notes: string | null;
  listings_count: number;
}

export async function getOwnerContacts(search = ""): Promise<OwnerContact[]> {
  const result = await apiRequest<{ items?: OwnerContact[] }>(`/admin/owner-contacts${search ? `?q=${encodeURIComponent(search)}` : ""}`);
  if (!Array.isArray(result?.items)) throw new Error("La liste des propriétaires reçue est invalide.");
  return result.items;
}

export function createOwnerContact(values: { name: string; phone: string; notes: string | null }): Promise<OwnerContact> {
  return apiRequest<OwnerContact>("/admin/owner-contacts", "POST", values);
}

export function updateOwnerContact(id: number, values: { name: string; phone: string; notes: string | null }): Promise<OwnerContact> {
  return apiRequest<OwnerContact>(`/admin/owner-contacts/${id}`, "PUT", values);
}

export function deleteOwnerContact(id: number): Promise<unknown> {
  return apiRequest(`/admin/owner-contacts/${id}`, "DELETE");
}
