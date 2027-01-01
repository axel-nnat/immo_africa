/**
 * Détails d'un bien, tels que les locataires les demandent au Cameroun.
 * Reflet de App\Support\ListingDetails côté API ; tout est facultatif.
 */
export interface ListingDetails {
  bedrooms?: number;
  bathrooms?: number;
  furnished?: boolean;
  floor?: number;
  advance_months?: number;
  electricity?: "prepaid_own" | "own_meter" | "shared" | "included";
  water?: "cde" | "forage" | "cde_forage" | "none";
  generator?: boolean;
  guard?: boolean;
  parking?: boolean;
  road?: "paved" | "unpaved";
}

export const ELECTRICITY_LABELS: Record<NonNullable<ListingDetails["electricity"]>, string> = {
  prepaid_own: "Compteur prépayé individuel",
  own_meter: "Compteur individuel",
  shared: "Compteur partagé",
  included: "Électricité comprise",
};

export const WATER_LABELS: Record<NonNullable<ListingDetails["water"]>, string> = {
  cde: "Eau CDE",
  forage: "Forage",
  cde_forage: "Eau CDE et forage",
  none: "Pas d’eau courante",
};

export const ROAD_LABELS: Record<NonNullable<ListingDetails["road"]>, string> = {
  paved: "Route goudronnée",
  unpaved: "Route non goudronnée",
};

function int(value: unknown, min: number, max: number): number | undefined {
  const number = typeof value === "number" ? value : Number(value);
  return Number.isInteger(number) && number >= min && number <= max ? number : undefined;
}

function oneOf<T extends string>(value: unknown, allowed: Record<T, string>): T | undefined {
  return typeof value === "string" && value in allowed ? (value as T) : undefined;
}

/** Ne garde que des valeurs connues et au bon type. */
export function mapDetails(raw: unknown): ListingDetails {
  if (typeof raw !== "object" || raw === null || Array.isArray(raw)) return {};
  const value = raw as Record<string, unknown>;
  const details: ListingDetails = {
    bedrooms: int(value.bedrooms, 0, 20),
    bathrooms: int(value.bathrooms, 0, 20),
    floor: int(value.floor, 0, 50),
    advance_months: int(value.advance_months, 0, 24),
    electricity: oneOf(value.electricity, ELECTRICITY_LABELS),
    water: oneOf(value.water, WATER_LABELS),
    road: oneOf(value.road, ROAD_LABELS),
  };
  for (const key of ["furnished", "generator", "guard", "parking"] as const) {
    if (typeof value[key] === "boolean") details[key] = value[key];
  }
  return Object.fromEntries(Object.entries(details).filter(([, item]) => item !== undefined)) as ListingDetails;
}

export function plural(count: number, word: string): string {
  return `${count} ${word}${count > 1 ? "s" : ""}`;
}

/** « 2 chambres · Meublé » : le résumé court des cartes de résultats. */
export function shortFacts(bedrooms: number | null | undefined, furnished: boolean | null | undefined): string[] {
  const facts: string[] = [];
  if (typeof bedrooms === "number" && bedrooms > 0) facts.push(plural(bedrooms, "chambre"));
  if (furnished) facts.push("Meublé");
  return facts;
}

export function floorLabel(floor: number): string {
  return floor === 0 ? "Rez-de-chaussée" : floor === 1 ? "1er étage" : `${floor}e étage`;
}

const DATE = new Intl.DateTimeFormat("fr-FR", { day: "numeric", month: "long", timeZone: "UTC" });

/** « Disponible maintenant » ou « Disponible dès le 1 février ». */
export function availabilityLabel(availableFrom: string | null | undefined, today = new Date()): string | null {
  if (!availableFrom || !/^\d{4}-\d{2}-\d{2}$/.test(availableFrom)) return null;
  const date = new Date(`${availableFrom}T00:00:00Z`);
  const now = Date.UTC(today.getUTCFullYear(), today.getUTCMonth(), today.getUTCDate());
  return date.getTime() <= now ? "Disponible maintenant" : `Disponible dès le ${DATE.format(date)}`;
}

/** Vrai si la date ISO date de moins de `days` jours (annonce « Nouveau »). */
export function isRecent(iso: string | null | undefined, days: number, now: Date = new Date()): boolean {
  if (!iso) return false;
  const time = new Date(iso).getTime();
  return Number.isFinite(time) && now.getTime() - time < days * 86_400_000 && time <= now.getTime() + 60_000;
}
