import { PUBLIC_API_BASE_URL } from "@/lib/api";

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

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

async function apiRequest<T>(path: string, token: string, body?: object): Promise<T> {
  let response: Response;
  try {
    response = await fetch(`${PUBLIC_API_BASE_URL}${path}`, {
      method: body ? "POST" : "GET",
      cache: "no-store",
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
        ...(body ? { "Content-Type": "application/json" } : {}),
      },
      ...(body ? { body: JSON.stringify(body) } : {}),
    });
  } catch {
    throw new Error("API injoignable. Vérifiez le réseau et l’adresse de l’API.");
  }

  let payload: unknown;
  try {
    payload = await response.json();
  } catch {
    throw new Error(`Réponse API invalide (HTTP ${response.status}).`);
  }
  if (!response.ok) {
    if (response.status === 401) throw new Error("Jeton absent ou expiré. Authentifiez-vous à nouveau.");
    if (response.status === 403) throw new Error("Ce compte ne dispose pas du rôle administrateur.");
    const message = isRecord(payload) && typeof payload.message === "string"
      ? payload.message
      : `La requête a échoué (HTTP ${response.status}).`;
    throw new Error(message);
  }
  if (!isRecord(payload) || !("data" in payload)) {
    throw new Error("La réponse API ne contient pas les données attendues.");
  }
  return payload.data as T;
}

export async function getModerationQueue(token: string): Promise<ModerationListing[]> {
  const data = await apiRequest<unknown>("/api/v1/admin/moderation/listings", token);
  if (!isRecord(data) || !Array.isArray(data.data)) {
    throw new Error("La file de modération reçue est invalide.");
  }
  return data.data as ModerationListing[];
}

export function submitModerationDecision(
  listingId: number,
  decision: ModerationDecision,
  token: string,
  data?: { reason_code?: string; message?: string },
): Promise<ModerationListing> {
  return apiRequest(
    `/api/v1/admin/moderation/listings/${listingId}/${decision}`,
    token,
    data ?? {},
  );
}
