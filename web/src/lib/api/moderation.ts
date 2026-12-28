import { apiRequest } from "./client";

export interface ModerationListing {
  id: number;
  owner: { id: number; name: string | null };
  title: string | null;
  description: string | null;
  price: number;
  price_period: string;
  city: string | null;
  neighborhood: string | null;
  landmark: string | null;
  photo_urls: unknown[];
  video_url: string | null;
  media: { failed_count: number };
  sla: {
    deadline_at: string;
    elapsed_minutes: number;
    remaining_minutes: number;
    state: "ok" | "warning" | "breached";
  } | null;
  flags: Array<{ code: string; label_fr: string; points: number }>;
}

export type ModerationDecision = "approve" | "reject" | "request-correction";

export async function getModerationQueue(): Promise<{ listings: ModerationListing[]; total: number }> {
  const page = await apiRequest<{ data?: ModerationListing[]; total?: number }>("/admin/moderation/listings?per_page=50");
  if (!Array.isArray(page?.data)) throw new Error("La file de modération reçue est invalide.");
  return { listings: page.data, total: page.total ?? page.data.length };
}

export function submitModerationDecision(
  listingId: number,
  decision: ModerationDecision,
  data: { reason_code?: string; message?: string } = {},
): Promise<ModerationListing> {
  return apiRequest(`/admin/moderation/listings/${listingId}/${decision}`, "POST", data);
}
