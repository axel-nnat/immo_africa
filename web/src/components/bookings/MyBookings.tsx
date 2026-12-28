"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { ConfirmAction } from "@/components/applications/ConfirmAction";
import { WriteButton } from "@/components/messages/WriteButton";
import { Badge, Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { BOOKING_STATES, bookingDay, type Booking, type BookingStatus } from "@/lib/api/bookings";
import { apiRequest } from "@/lib/api/client";
import { formatDateRange, formatFcfa, formatPhone } from "@/lib/format";
import { ReviewForm } from "./ReviewForm";

const EXPLANATIONS: Partial<Record<BookingStatus, string>> = {
  requested: "L’autorisation de paiement est en cours. Sans confirmation, la demande expire au bout de 15 minutes.",
  preauthorized: "Le propriétaire a 24 heures pour répondre. Le montant n’est débité que s’il accepte.",
  payment_failed: "L’autorisation de paiement n’a pas abouti. Rien n’a été débité.",
  declined: "Le propriétaire a refusé cette réservation. Le montant est débloqué.",
  auto_declined: "Le propriétaire n’a pas répondu à temps. Le montant est débloqué.",
  cancelled: "Cette réservation est annulée.",
};

function ArrivalCode({ booking }: { booking: Booking }) {
  const [svg, setSvg] = useState<string | null>(null);
  const [error, setError] = useState(false);

  useEffect(() => {
    let active = true;
    apiRequest<{ qr_svg: string }>(`/bookings/${booking.id}/qr-code`)
      .then((voucher) => active && setSvg(voucher.qr_svg))
      .catch(() => active && setError(true));
    return () => {
      active = false;
    };
  }, [booking.id]);

  return (
    <div className="flex flex-wrap items-center gap-6 rounded-xl bg-sand p-5">
      {svg ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img src={`data:image/svg+xml;utf8,${encodeURIComponent(svg)}`} alt="Code d’arrivée à scanner" className="h-44 w-44 rounded-lg bg-white p-2" />
      ) : (
        <span className="grid h-44 w-44 place-items-center rounded-lg bg-white p-3 text-center text-sm text-ink-soft">
          {error ? "Le dessin du code ne s’affiche pas : utilisez la référence." : "Chargement du code…"}
        </span>
      )}
      <div className="flex min-w-0 flex-[1_1_260px] flex-col gap-2">
        <strong>Présentez ce code à votre arrivée</strong>
        <p className="text-ink-soft">
          Le propriétaire le scanne pour confirmer que c’est bien vous. Gardez une capture d’écran si le réseau est faible sur place.
        </p>
        <p>
          Référence : <span className="font-mono font-semibold">{booking.reference}</span>
        </p>
        <dl className="flex flex-wrap gap-x-8 gap-y-2">
          <div>
            <dt className="text-[15px] text-ink-soft">Payé</dt>
            <dd className="font-mono font-semibold">{formatFcfa(booking.price.total_payable)}</dd>
          </div>
          {booking.owner.phone && (
            <div>
              <dt className="text-[15px] text-ink-soft">Propriétaire</dt>
              <dd>
                <a href={`tel:${booking.owner.phone}`} className="link font-mono">
                  {formatPhone(booking.owner.phone)}
                </a>
              </dd>
            </div>
          )}
        </dl>
      </div>
    </div>
  );
}

function BookingCard({ initial }: { initial: Booking }) {
  const [booking, setBooking] = useState(initial);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const { listing, status } = booking;
  const state = BOOKING_STATES[status];

  async function cancel() {
    setBusy(true);
    setError(null);
    try {
      setBooking(await apiRequest<Booking>(`/bookings/${booking.id}/cancel`, "POST"));
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’annulation a échoué. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <li className="card flex flex-col gap-4 p-6">
      <div className="flex flex-wrap items-center gap-4">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={listing?.photo_url ?? NO_PHOTO_URL} alt="" className="h-[90px] w-[120px] rounded-[10px] object-cover" />
        <div className="flex min-w-0 flex-[1_1_220px] flex-col gap-1">
          <h2 className="font-serif text-xl font-semibold leading-tight">
            {listing?.status === "published" ? (
              <Link href={`/annonce/${listing.id}`} className="hover:text-forest hover:underline">
                {listing.title}
              </Link>
            ) : (
              (listing?.title ?? "Annonce supprimée")
            )}
          </h2>
          <span className="text-ink-soft">
            {[
              [listing?.neighborhood, listing?.city].filter(Boolean).join(", "),
              formatDateRange(bookingDay(booking.start_at), bookingDay(booking.end_at)),
              formatFcfa(booking.price.total_payable),
            ]
              .filter(Boolean)
              .join(" · ")}
          </span>
        </div>
        <Badge tone={state.tone}>{state.label}</Badge>
      </div>
      {EXPLANATIONS[status] && <p className="text-ink-soft">{EXPLANATIONS[status]}</p>}
      {status === "accepted" && <ArrivalCode booking={booking} />}
      {status === "completed" && <ReviewForm bookingId={booking.id} done={booking.reviewed_by_me} />}
      {error && <Notice tone="error">{error}</Notice>}
      <div className="flex flex-wrap gap-3 empty:hidden">
        {listing && ["preauthorized", "accepted", "completed"].includes(status) && (
          <WriteButton listingId={listing.id} recipientId={booking.owner.id} label="Écrire au propriétaire" />
        )}
        {(status === "requested" || status === "preauthorized") && (
          <ConfirmAction
            label="Annuler ma demande"
            question="Annuler cette demande ? Le montant sera débloqué et les dates libérées."
            confirmLabel="Oui, annuler"
            tone="danger"
            busy={busy}
            onConfirm={() => void cancel()}
          />
        )}
      </div>
    </li>
  );
}

export function MyBookings({ bookings }: { bookings: Booking[] }) {
  if (bookings.length === 0) {
    return (
      <div className="card flex flex-col items-start gap-3 p-6">
        <h2 className="title-section">Aucune réservation</h2>
        <p className="text-ink-soft">Les salles et logements loués à la journée se réservent depuis leur annonce.</p>
        <Link href="/recherche?usage_class=event" className="btn btn-primary">
          Voir les lieux à réserver
        </Link>
      </div>
    );
  }
  return (
    <ul className="flex flex-col gap-5">
      {bookings.map((booking) => (
        <BookingCard key={booking.id} initial={booking} />
      ))}
    </ul>
  );
}
