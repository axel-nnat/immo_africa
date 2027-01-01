import type { UsageClass } from "@/lib/types";

/** Reflet de App\Enums\UsageClass et PropertyType::allowedFor() côté API. */
export const USAGE_OPTIONS: { value: UsageClass; label: string }[] = [
  { value: "residential", label: "Ménage" },
  { value: "business", label: "Business" },
  { value: "event", label: "Évènement" },
];

export const PROPERTY_TYPE_LABELS: Record<string, string> = {
  studio: "Studio",
  apartment: "Appartement",
  villa: "Villa",
  room: "Chambre",
  shared: "Colocation",
  office: "Bureau",
  shop: "Commerce",
  warehouse: "Entrepôt",
  land: "Terrain à vocation économique",
  event_hall: "Salle",
};

export const PROPERTY_TYPES: Record<UsageClass, string[]> = {
  residential: ["studio", "apartment", "villa", "room", "shared"],
  business: ["office", "shop", "warehouse", "land"],
  event: ["event_hall", "studio", "apartment", "villa", "room"],
};

/** Équipements en plus (l’eau, l’électricité, le parking et le gardien ont leurs propres champs). */
export const AMENITIES = ["climatisation", "cuisine équipée", "balcon ou terrasse", "wifi", "ascenseur", "piscine", "eau chaude"];

export const CITIES: Record<string, [number, number]> = {
  Douala: [4.0511, 9.7679],
  Yaoundé: [3.848, 11.5021],
  Kribi: [2.9373, 9.9077],
};

export function capitalize(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1);
}
