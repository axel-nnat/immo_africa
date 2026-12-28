export type BookingStatus =
  | "requested"
  | "preauthorized"
  | "payment_failed"
  | "accepted"
  | "declined"
  | "auto_declined"
  | "cancelled"
  | "completed";

export interface BookingParty {
  id: number;
  display_name: string;
  identity_verified: boolean;
  /** Visible seulement une fois la réservation acceptée. */
  phone: string | null;
}

export interface Booking {
  id: number;
  /** Connue du client seul : il la présente à l'arrivée. */
  reference: string | null;
  status: BookingStatus;
  start_at: string;
  end_at: string;
  price: {
    units: number;
    unit_price: number;
    subtotal: number;
    seeker_fee: number;
    owner_fee: number;
    total_payable: number;
    owner_net: number;
  };
  response_due_at: string | null;
  listing: { id: number; owner_id: number; status: string; title: string; neighborhood: string | null; city: string | null; photo_url: string | null } | null;
  owner: BookingParty;
  seeker: BookingParty;
  reviewed_by_me: boolean;
}

/** « 2027-01-22T00:00:00+01:00 » : la date est déjà celle de Douala. */
export function bookingDay(value: string): string {
  return value.slice(0, 10);
}

export const BOOKING_STATES: Record<BookingStatus, { label: string; tone: string }> = {
  requested: { label: "Paiement à confirmer", tone: "bg-ocre-tint text-ocre-ink" },
  preauthorized: { label: "En attente de réponse", tone: "bg-ocre-tint text-ocre-ink" },
  payment_failed: { label: "Paiement non abouti", tone: "bg-terracotta-tint text-terracotta-ink" },
  accepted: { label: "Acceptée", tone: "bg-forest-tint text-forest-ink" },
  declined: { label: "Refusée", tone: "bg-terracotta-tint text-terracotta-ink" },
  auto_declined: { label: "Sans réponse", tone: "bg-terracotta-tint text-terracotta-ink" },
  cancelled: { label: "Annulée", tone: "bg-sand text-sand-ink" },
  completed: { label: "Terminée", tone: "bg-sand text-sand-ink" },
};
