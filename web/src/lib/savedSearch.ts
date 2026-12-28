import { formatFcfa } from "./format";
import { PROPERTY_TYPE_LABELS, USAGE_OPTIONS } from "./listingOptions";

export interface SavedSearch {
  id: number;
  name: string | null;
  criteria: Record<string, string | number | string[] | null>;
  is_active: boolean;
}

/** Critères de l'adresse de recherche que l'API sait surveiller. */
const KEYS = ["q", "usage_class", "property_type", "city", "neighborhood", "price_min", "price_max"] as const;

export function criteriaFromParams(params: { get(key: string): string | null }): Record<string, string | number> {
  const criteria: Record<string, string | number> = {};
  for (const key of KEYS) {
    const value = params.get(key);
    if (value) criteria[key] = key.startsWith("price_") ? Number(value) : value;
  }
  return criteria;
}

/** « Ménage · Douala · jusqu’à 200 000 FCFA ». */
export function describeCriteria(criteria: SavedSearch["criteria"]): string {
  const usage = USAGE_OPTIONS.find((option) => option.value === criteria.usage_class)?.label;
  const type = typeof criteria.property_type === "string" ? PROPERTY_TYPE_LABELS[criteria.property_type] : null;
  return [
    usage,
    type,
    criteria.q && `« ${criteria.q} »`,
    criteria.neighborhood,
    criteria.city,
    criteria.price_min && `à partir de ${formatFcfa(Number(criteria.price_min))}`,
    criteria.price_max && `jusqu’à ${formatFcfa(Number(criteria.price_max))}`,
  ]
    .filter(Boolean)
    .join(" · ");
}

export function searchHref(criteria: SavedSearch["criteria"]): string {
  const params = new URLSearchParams();
  for (const key of KEYS) if (criteria[key]) params.set(key, String(criteria[key]));
  return `/recherche?${params.toString()}`;
}
