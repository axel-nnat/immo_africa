import type { OwnerListing } from "@/lib/api/ownerListings";
import type { ListingDetails } from "@/lib/details";
import { PROPERTY_TYPES } from "@/lib/listingOptions";
import type { UsageClass } from "@/lib/types";

export interface PublishFields {
  usage: UsageClass;
  type: string;
  title: string;
  surface: string;
  description: string;
  amenities: string[];
  city: string;
  neighborhood: string;
  landmark: string;
  position: { lat: number; lng: number } | null;
  period: "month" | "day" | "one_time";
  price: string;
  charges: string;
  deposit: string;
  /** Chambres, douches, meublé, avance, compteur, eau… (tout est facultatif). */
  details: ListingDetails;
  availableFrom: string;
  /** Fiche du propriétaire qui a confié le bien (équipe seulement). */
  ownerContactId: number | null;
}

export const MAX_PHOTOS = 20;
export const MAX_PHOTO_BYTES = 8 * 1024 * 1024;
export const PHOTO_TYPES = ["image/jpeg", "image/png", "image/webp"];

export function initialFields(listing: OwnerListing | null): PublishFields {
  const usage = listing?.usage_class ?? "residential";
  const text = (value: number | null | undefined) => (value === null || value === undefined ? "" : String(value));
  return {
    usage,
    type: listing?.property_type ?? PROPERTY_TYPES[usage][0],
    title: listing?.title ?? "",
    surface: text(listing?.surface_m2),
    description: listing?.description ?? "",
    amenities: listing?.amenities ?? [],
    city: listing?.city ?? "Douala",
    neighborhood: listing?.neighborhood ?? "",
    landmark: listing?.landmark ?? "",
    position: listing?.lat != null && listing.lng != null ? { lat: listing.lat, lng: listing.lng } : null,
    period: listing?.price_period ?? "month",
    price: text(listing?.price),
    charges: text(listing?.charges),
    deposit: text(listing?.deposit_amount),
    details: listing?.details ?? {},
    availableFrom: listing?.available_from ?? "",
    ownerContactId: listing?.owner_contact?.id ?? null,
  };
}

/** Accepte « 180 000 », « 180.000 » ou « 180000 FCFA ». Vide = null, illisible = NaN. */
export function parseAmount(value: string): number | null {
  const cleaned = value.replace(/f\s*cfa|xaf/gi, "").replace(/[\s.,]/g, "");
  if (cleaned === "") return null;
  return /^\d{1,12}$/.test(cleaned) ? Number(cleaned) : Number.NaN;
}

export function parseSurface(value: string): number | null {
  const cleaned = value.replace(/[\s]/g, "").replace(",", ".");
  if (cleaned === "") return null;
  return /^\d{1,6}(\.\d+)?$/.test(cleaned) ? Number(cleaned) : Number.NaN;
}

/** Message d'erreur de l'étape demandée (1 à 3), ou null si elle est complète. */
export function stepError(step: number, fields: PublishFields): string | null {
  if (step === 1) {
    if (!fields.title.trim()) return "Donnez un titre à votre annonce.";
    if (Number.isNaN(parseSurface(fields.surface))) return "La surface doit être un nombre, par exemple 92.";
  }
  if (step === 2) {
    if (!fields.neighborhood.trim()) return "Indiquez le quartier.";
    if (!fields.position) return "Touchez la carte pour placer le bien.";
  }
  if (step === 3) {
    const price = parseAmount(fields.price);
    if (price === null || price === 0) return "Indiquez un prix pour continuer.";
    if ([price, parseAmount(fields.charges), parseAmount(fields.deposit)].some(Number.isNaN)) {
      return "Écrivez les montants en chiffres, par exemple 180 000.";
    }
  }
  return null;
}

export function toPayload(fields: PublishFields) {
  return {
    usage_class: fields.usage,
    property_type: fields.type,
    price_period: fields.period,
    title: fields.title.trim(),
    description: fields.description.trim() || null,
    price: parseAmount(fields.price),
    charges: parseAmount(fields.charges),
    deposit_amount: parseAmount(fields.deposit),
    surface_m2: parseSurface(fields.surface),
    city: fields.city,
    neighborhood: fields.neighborhood.trim(),
    landmark: fields.landmark.trim() || null,
    lat: fields.position?.lat,
    lng: fields.position?.lng,
    amenities: fields.amenities,
    details: fields.details,
    available_from: fields.availableFrom || null,
    owner_contact_id: fields.ownerContactId,
  };
}

export function photoError(file: { name: string; type: string; size: number }): string | null {
  if (!PHOTO_TYPES.includes(file.type)) return `« ${file.name} » n’est pas une photo JPG, PNG ou WebP.`;
  if (file.size > MAX_PHOTO_BYTES) return `« ${file.name} » dépasse 8 Mo.`;
  return null;
}
