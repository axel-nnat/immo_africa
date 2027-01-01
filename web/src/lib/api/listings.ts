import { API_BASE_URL } from "@/lib/api";
import { addDays, CALENDAR_MONTHS, todayInDouala, type BlockedRange } from "@/lib/booking";
import { mapDetails, type ListingDetails } from "@/lib/details";
import { mapPanoramas, type Panorama } from "@/lib/panoramas";
import type { ListingSearchResult } from "@/lib/types";

export type ListingApiErrorKind = "not_found" | "unavailable";

export class ListingApiError extends Error {
  constructor(
    public readonly kind: ListingApiErrorKind,
    message: string,
    public readonly status?: number,
  ) {
    super(message);
    this.name = "ListingApiError";
  }
}

export type UsageClass = "residential" | "business" | "event";
export type PricePeriod = "month" | "day" | "one_time";

export interface ListingDetail {
  id: number;
  usage_class: UsageClass | null;
  property_type: string | null;
  price_period: PricePeriod | null;
  title: string | null;
  description: string | null;
  price: number | null;
  charges: number | null;
  deposit_amount: number | null;
  surface_m2: number | null;
  city: string | null;
  neighborhood: string | null;
  landmark: string | null;
  display_location: string | null;
  lat: number | null;
  lng: number | null;
  amenities: string[];
  photo_urls: string[];
  /** Visite virtuelle 360°, si l'équipe l'a préparée. */
  panoramas?: Panorama[];
  has_tour?: boolean;
  details?: ListingDetails;
  available_from?: string | null;
  /** Ancien prix, pendant les 14 jours qui suivent une baisse. */
  previous_price?: number | null;
  /** Bien loué : la page reste visible 30 jours avec « Déjà loué ». */
  rented_at?: string | null;
  /** Visiteurs différents sur la page ces 7 derniers jours. */
  views_7d?: number;
  indice_immoafrica: number | null;
  published_at: string | null;
  owner_id?: number | null;
  owner?: { display_name: string; identity_verified: boolean } | null;
}

export type InspectionCategory =
  | "emplacement_quartier"
  | "securite_surveillance"
  | "etat_batiment"
  | "equipements_services"
  | "environnement_cadre_vie"
  | "accessibilite_transport";

export interface PublicInspection {
  category_scores: Partial<Record<InspectionCategory, number>>;
  final_index: number | null;
  inspection_notes: Array<{ category: string | null; description: string }>;
  inspected_at: string | null;
}

type UnknownRecord = Record<string, unknown>;

function isRecord(value: unknown): value is UnknownRecord {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function nullableString(value: unknown): string | null {
  return typeof value === "string" ? value : null;
}

function nullableNumber(value: unknown): number | null {
  if (typeof value === "number" && Number.isFinite(value)) return value;
  if (typeof value === "string" && value.trim() !== "" && Number.isFinite(Number(value))) {
    return Number(value);
  }
  return null;
}

export function photoUrl(value: unknown): string | null {
  if (typeof value === "string") return value;
  if (!isRecord(value)) return null;
  for (const key of ["medium_url", "medium", "large_url", "large", "thumbnail_url", "thumbnail"]) {
    const url = value[key];
    if (typeof url === "string" && url.length > 0) return url;
  }
  return null;
}

function mapApiPhotoUrls(value: unknown): string[] {
  if (!Array.isArray(value)) return [];
  return value.map(photoUrl).filter((url): url is string => url !== null);
}

export function mapApiListing(value: unknown): ListingDetail {
  if (!isRecord(value)) {
    throw new ListingApiError("unavailable", "La réponse de l'annonce est invalide.");
  }
  const id = nullableNumber(value.id);
  if (id === null || !Number.isInteger(id) || id < 1) {
    throw new ListingApiError("unavailable", "La réponse de l'annonce est invalide.");
  }
  const usageClass = value.usage_class;
  const pricePeriod = value.price_period;

  return {
    id,
    usage_class:
      usageClass === "residential" || usageClass === "business" || usageClass === "event"
        ? usageClass
        : null,
    property_type: nullableString(value.property_type),
    price_period:
      pricePeriod === "month" || pricePeriod === "day" || pricePeriod === "one_time"
        ? pricePeriod
        : null,
    title: nullableString(value.title),
    description: nullableString(value.description),
    price: nullableNumber(value.price),
    charges: nullableNumber(value.charges),
    deposit_amount: nullableNumber(value.deposit_amount),
    surface_m2: nullableNumber(value.surface_m2),
    city: nullableString(value.city),
    neighborhood: nullableString(value.neighborhood),
    landmark: nullableString(value.landmark),
    display_location: nullableString(value.display_location),
    lat: nullableNumber(value.lat),
    lng: nullableNumber(value.lng),
    amenities: Array.isArray(value.amenities)
      ? value.amenities.filter((item): item is string => typeof item === "string")
      : [],
    photo_urls: mapApiPhotoUrls(value.photo_urls),
    panoramas: mapPanoramas(value.panoramas),
    has_tour: value.has_tour === true,
    details: mapDetails(value.details),
    available_from: nullableString(value.available_from),
    previous_price: nullableNumber(value.previous_price),
    rented_at: nullableString(value.rented_at),
    views_7d: nullableNumber(value.views_7d) ?? 0,
    indice_immoafrica: nullableNumber(value.indice_immoafrica),
    published_at: nullableString(value.published_at),
    owner_id: nullableNumber(value.owner_id),
    owner:
      isRecord(value.owner) && typeof value.owner.display_name === "string"
        ? { display_name: value.owner.display_name, identity_verified: value.owner.identity_verified === true }
        : null,
  };
}

function mapApiInspection(value: unknown): PublicInspection {
  if (!isRecord(value)) {
    throw new ListingApiError("unavailable", "La réponse de l'inspection est invalide.");
  }

  const categoryScores: Partial<Record<InspectionCategory, number>> = {};
  const rawScores = value.category_scores;
  if (isRecord(rawScores)) {
    for (const category of [
      "emplacement_quartier",
      "securite_surveillance",
      "etat_batiment",
      "equipements_services",
      "environnement_cadre_vie",
      "accessibilite_transport",
    ] as const) {
      const score = nullableNumber(rawScores[category]);
      if (score !== null) categoryScores[category] = score;
    }
  }

  const rawNotes = value.risk_flags;
  const inspectionNotes = Array.isArray(rawNotes)
    ? rawNotes.flatMap((flag) => {
        if (!isRecord(flag) || typeof flag.description !== "string") return [];
        return [{ category: nullableString(flag.category), description: flag.description }];
      })
    : [];

  return {
    category_scores: categoryScores,
    final_index: nullableNumber(value.final_index),
    inspection_notes: inspectionNotes,
    inspected_at: nullableString(value.inspected_at),
  };
}

async function fetchApiResource(path: string): Promise<unknown> {
  let response: Response;
  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      cache: "no-store",
      signal: AbortSignal.timeout(8000),
    });
  } catch {
    throw new ListingApiError("unavailable", "Les annonces ne peuvent pas s’afficher pour le moment.");
  }

  if (response.status === 404) {
    throw new ListingApiError("not_found", "Cette annonce est introuvable.", 404);
  }
  if (!response.ok) {
    throw new ListingApiError(
      "unavailable",
      "Les annonces ne peuvent pas s’afficher pour le moment.",
      response.status,
    );
  }

  let body: unknown;
  try {
    body = await response.json();
  } catch {
    throw new ListingApiError("unavailable", "La réponse du service des annonces est invalide.");
  }

  if (!isRecord(body) || !("data" in body)) {
    throw new ListingApiError("unavailable", "La réponse du service des annonces est invalide.");
  }
  return body.data;
}

function listingIdPath(id: number): string {
  if (!Number.isInteger(id) || id < 1) {
    throw new ListingApiError("not_found", "Cette annonce est introuvable.", 404);
  }
  return `/api/v1/listings/${id}`;
}

export async function getListing(id: number): Promise<ListingDetail> {
  return mapApiListing(await fetchApiResource(listingIdPath(id)));
}

/** Annonces proches (même usage, même ville, prix voisin) ; liste vide si l'API ne répond pas. */
export async function getSimilarListings(id: number): Promise<ListingSearchResult[]> {
  try {
    const data = await fetchApiResource(`${listingIdPath(id)}/similar`);
    return isRecord(data) && Array.isArray(data.items) ? (data.items as ListingSearchResult[]) : [];
  } catch {
    return [];
  }
}

export async function getInspection(id: number): Promise<PublicInspection | null> {
  try {
    const rawInspection = await fetchApiResource(`${listingIdPath(id)}/inspection`);
    return mapApiInspection(rawInspection);
  } catch (error) {
    if (error instanceof ListingApiError && error.kind === "not_found") return null;
    throw error;
  }
}

/** Séjours déjà pris pendant les mois ouverts à la réservation ; null si l'information manque. */
export async function getBlockedRanges(id: number): Promise<BlockedRange[] | null> {
  const today = todayInDouala();
  const until = addDays(today, 31 * (CALENDAR_MONTHS + 1));
  try {
    const data = await fetchApiResource(`${listingIdPath(id)}/availability?start_at=${today}&end_at=${until}`);
    return isRecord(data) && Array.isArray(data.blocked_ranges) ? (data.blocked_ranges as BlockedRange[]) : null;
  } catch (error) {
    if (error instanceof ListingApiError) return null;
    throw error;
  }
}
