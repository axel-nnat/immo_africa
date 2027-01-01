import { mapApiListing, type ListingDetail } from "./listings";

export type ListingStatus = "draft" | "pending_moderation" | "published" | "rejected" | "archived";

export interface OwnerPhoto {
  id: string;
  url: string | null;
  failed: boolean;
}

export interface OwnerListing extends ListingDetail {
  status: ListingStatus;
  moderation_message: string | null;
  photos: OwnerPhoto[];
  /** Fiche du propriétaire (visible par l'équipe seulement). */
  owner_contact: { id: number; name: string; phone: string } | null;
}

export type OwnerState = "published" | "review" | "correction" | "rejected" | "draft" | "archived";

export function ownerState(listing: Pick<OwnerListing, "status" | "moderation_message">): OwnerState {
  switch (listing.status) {
    case "published":
      return "published";
    case "pending_moderation":
      return "review";
    case "rejected":
      return "rejected";
    case "archived":
      return "archived";
    default:
      // L'API remet en brouillon une annonce à corriger : seul le message la distingue.
      return listing.moderation_message ? "correction" : "draft";
  }
}

const STATUSES: readonly string[] = ["draft", "pending_moderation", "published", "rejected", "archived"];

export function mapOwnerListing(value: unknown): OwnerListing {
  const listing = mapApiListing(value);
  const raw = value as Record<string, unknown>;
  const photos = Array.isArray(raw.photo_urls) ? (raw.photo_urls as unknown[]) : [];
  return {
    ...listing,
    status: STATUSES.includes(String(raw.status)) ? (raw.status as ListingStatus) : "draft",
    moderation_message: typeof raw.moderation_message === "string" ? raw.moderation_message : null,
    owner_contact: mapOwnerContact(raw.owner_contact),
    photos: photos.flatMap((photo) => {
      if (typeof photo !== "object" || photo === null) return [];
      const { id, medium_url, status } = photo as Record<string, unknown>;
      if (typeof id !== "string") return [];
      return [{ id, url: typeof medium_url === "string" ? medium_url : null, failed: status === "failed" }];
    }),
  };
}

function mapOwnerContact(value: unknown): OwnerListing["owner_contact"] {
  if (typeof value !== "object" || value === null) return null;
  const { id, name, phone } = value as Record<string, unknown>;
  return typeof id === "number" && typeof name === "string" && typeof phone === "string" ? { id, name, phone } : null;
}
