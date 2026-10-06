import {
  MS_PER_DAY,
  OFFLINE_MAX_PRECACHED_PHOTOS,
  OFFLINE_SCHEMA_VERSION,
  OFFLINE_SNAPSHOT_TTL_DAYS,
} from "./constants";

export type JsonValue =
  | string
  | number
  | boolean
  | null
  | JsonValue[]
  | { [key: string]: JsonValue };

export type JsonObject = { [key: string]: JsonValue };

export interface OfflineSnapshot {
  id: string;
  /** Horodatage de consultation (millisecondes depuis 1970). */
  savedAt: number;
  schemaVersion: number;
  detail: JsonObject;
  inspection: JsonObject | null;
}

/**
 * LISTE BLANCHE (niveau 1). À ALIGNER avec le type réel `ListingDetail` produit par la couche de
 * mapping du lot 8B-0 (noms de clés exacts). Un champ absent de cette liste n'est jamais stocké.
 */
export const PUBLIC_LISTING_FIELDS: readonly string[] = [
  "id",
  "title",
  "description",
  "usage_class",
  "usageClass",
  "property_type",
  "propertyType",
  "price",
  "price_period",
  "pricePeriod",
  "charges",
  "deposit_amount",
  "depositAmount",
  "surface_m2",
  "surfaceM2",
  "city",
  "neighborhood",
  "landmark",
  "display_location",
  "displayLocation",
  "amenities",
  "photos",
  "photo_urls",
  "photoUrls",
  "published_at",
  "publishedAt",
];

/** À ALIGNER avec le type réel `PublicInspection` (8B-0). */
export const PUBLIC_INSPECTION_FIELDS: readonly string[] = [
  "indice",
  "score",
  "categories",
  "vigilance_points",
  "vigilancePoints",
  "inspected_at",
  "inspectedAt",
  "updated_at",
  "updatedAt",
];

/**
 * Défense en profondeur (niveau 2) : même à l'intérieur d'un champ autorisé, toute clé dont le nom
 * évoque une donnée privée est supprimée, à n'importe quelle profondeur.
 */
const FORBIDDEN_KEY = /(phone|telephone|whatsapp|token|password|secret|risk|moderation|cni|email|authorization|api_?key)/i;
const MAX_DEPTH = 6;
const MAX_ARRAY_LENGTH = 200;

function sanitize(value: unknown, depth: number): JsonValue | undefined {
  if (depth > MAX_DEPTH) return undefined;
  if (value === null) return null;
  switch (typeof value) {
    case "string":
    case "boolean":
      return value;
    case "number":
      return Number.isFinite(value) ? value : null;
    case "object": {
      if (Array.isArray(value)) {
        const items: JsonValue[] = [];
        for (const item of value.slice(0, MAX_ARRAY_LENGTH)) {
          const clean = sanitize(item, depth + 1);
          if (clean !== undefined) items.push(clean);
        }
        return items;
      }
      const result: JsonObject = {};
      for (const [key, inner] of Object.entries(value as Record<string, unknown>)) {
        if (FORBIDDEN_KEY.test(key)) continue;
        const clean = sanitize(inner, depth + 1);
        if (clean !== undefined) result[key] = clean;
      }
      return result;
    }
    default:
      return undefined; // fonctions, symboles, bigint, undefined
  }
}

function pickPublic(input: object, allowed: readonly string[]): JsonObject {
  const source = input as Record<string, unknown>;
  const result: JsonObject = {};
  for (const key of allowed) {
    if (!(key in source) || FORBIDDEN_KEY.test(key)) continue;
    const clean = sanitize(source[key], 1);
    if (clean !== undefined) result[key] = clean;
  }
  return result;
}

export interface SnapshotOptions {
  now?: number;
  listingFields?: readonly string[];
  inspectionFields?: readonly string[];
}

export function toOfflineSnapshot(
  detail: object,
  inspection?: object | null,
  options: SnapshotOptions = {},
): OfflineSnapshot {
  const rawId = (detail as Record<string, unknown>).id;
  const validId =
    (typeof rawId === "string" && rawId.trim() !== "") ||
    (typeof rawId === "number" && Number.isFinite(rawId));
  if (!validId) {
    throw new TypeError("toOfflineSnapshot : l'annonce n'a pas d'identifiant exploitable.");
  }
  return {
    id: String(rawId),
    savedAt: options.now ?? Date.now(),
    schemaVersion: OFFLINE_SCHEMA_VERSION,
    detail: pickPublic(detail, options.listingFields ?? PUBLIC_LISTING_FIELDS),
    inspection: inspection
      ? pickPublic(inspection, options.inspectionFields ?? PUBLIC_INSPECTION_FIELDS)
      : null,
  };
}

/** Un instantané plus vieux que 7 jours (strictement) est « ancien ». */
export function isStale(
  snapshot: Pick<OfflineSnapshot, "savedAt">,
  now: number = Date.now(),
  ttlDays: number = OFFLINE_SNAPSHOT_TTL_DAYS,
): boolean {
  return now - snapshot.savedAt > ttlDays * MS_PER_DAY;
}

const PHOTO_KEYS = ["photos", "photoUrls", "photo_urls"] as const;

function isHttpUrl(candidate: unknown): candidate is string {
  if (typeof candidate !== "string") return false;
  try {
    const url = new URL(candidate);
    return url.protocol === "https:" || url.protocol === "http:";
  } catch {
    return false;
  }
}

/**
 * URL des photos à précharger pour le hors-ligne : au plus 3, variante `medium` d'abord.
 * Accepte une liste de chaînes ou d'objets { medium, large, thumbnail, url }.
 * À ALIGNER avec la forme réelle des photos dans `ListingDetail`.
 */
export function photoUrlsToPrecache(
  input: object,
  max: number = OFFLINE_MAX_PRECACHED_PHOTOS,
): string[] {
  const detail = input as Record<string, unknown>;
  const key = PHOTO_KEYS.find((candidate) => Array.isArray(detail[candidate]));
  if (!key) return [];
  const photos = detail[key] as unknown[];
  const urls: string[] = [];
  for (const photo of photos) {
    const candidate =
      typeof photo === "string"
        ? photo
        : photo && typeof photo === "object"
          ? ((photo as Record<string, unknown>).medium ??
            (photo as Record<string, unknown>).url ??
            (photo as Record<string, unknown>).large)
          : undefined;
    if (isHttpUrl(candidate) && !urls.includes(candidate)) urls.push(candidate);
    if (urls.length >= max) break;
  }
  return urls;
}
