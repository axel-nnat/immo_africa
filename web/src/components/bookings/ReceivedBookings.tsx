"use client";

import { useState } from "react";
import { AmountList } from "@/components/AmountList";
import { ConfirmAction } from "@/components/applications/ConfirmAction";
import { WriteButton } from "@/components/messages/WriteButton";
import { Badge, Notice } from "@/components/primitives";
import { BOOKING_STATES, bookingDay, type Booking } from "@/lib/api/bookings";
import { apiRequest } from "@/lib/api/client";
import { formatDateRange, formatDeadline, formatFcfa, formatPhone, withDe } from "@/lib/format";
import { ReviewForm } from "./ReviewForm";

function Received({ initial }: { initial: Booking }) {
  const [booking, setBooking] = useState(initial);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const { seeker, listing, status, price } = booking;
  const waiting = status === "preauthorized";
  const state = BOOKING_STATES[status];
  const name = withDe(seeker.display_name);

  async function respond(decision: "accept" | "decline") {
    setBusy(true);
    setError(null);
    try {
      setBooking(await apiRequest<Booking>(`/bookings/${booking.id}/respond`, "PUT", { decision }));
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Votre réponse n’a pas été enregistrée. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <li className="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
      <section aria-label={`Réservation ${name}`} className="card flex min-w-0 flex-col gap-4 p-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="title-section">Réservation {name}</h2>
          <Badge tone={state.tone}>
            {waiting && booking.response_due_at ? `Réponse avant ${formatDeadline(booking.response_due_at)}` : state.label}
          </Badge>
        </div>
        <p>
          {listing?.title}, {formatDateRange(bookingDay(booking.start_at), bookingDay(booking.end_at))}.
          {waiting && " Le montant est déjà bloqué sur le compte du client."}
        </p>
        <p className="text-ink-soft">{seeker.identity_verified ? "Identité confirmée par ImmoAfrica" : "Identité pas encore vérifiée"}</p>
        {waiting && (
          <>
            <div className="flex flex-wrap gap-3">
              <ConfirmAction
                label="Accepter la réservation"
                question={`Accepter la réservation ${name} ? Le client sera débité et vos numéros deviendront visibles l’un pour l’autre.`}
                confirmLabel="Oui, accepter"
                tone="primary"
                busy={busy}
                onConfirm={() => void respond("accept")}
              />
              <ConfirmAction
                label="Refuser"
                question={`Refuser la réservation ${name} ? Cette réponse est définitive.`}
                confirmLabel="Oui, refuser"
                tone="danger"
                busy={busy}
                onConfirm={() => void respond("decline")}
              />
            </div>
            <p className="hint">Sans réponse de votre part, la demande sera refusée automatiquement.</p>
          </>
        )}
        {status === "accepted" && (
          <>
            <Notice tone="success">Réservation acceptée. Les dates sont bloquées et le client a son code d’arrivée.</Notice>
            {seeker.phone && (
              <p>
                Téléphone du client :{" "}
                <a href={`tel:${seeker.phone}`} className="link font-mono">
                  {formatPhone(seeker.phone)}
                </a>
              </p>
            )}
          </>
        )}
        {status === "declined" && <Notice tone="neutral">Réservation refusée. Le montant est débloqué.</Notice>}
        {status === "completed" && <ReviewForm bookingId={booking.id} done={booking.reviewed_by_me} />}
        {error && <Notice tone="error">{error}</Notice>}
        {listing && (waiting || status === "accepted" || status === "completed") && (
          <div className="flex flex-wrap gap-3">
            <WriteButton listingId={listing.id} recipientId={seeker.id} label={`Écrire à ${seeker.display_name}`} />
          </div>
        )}
      </section>
      <section aria-label="Ce que vous recevez" className="card flex flex-col gap-4 p-6">
        <h3 className="font-serif text-xl font-semibold">Ce que vous recevez</h3>
        <AmountList
          lines={[
            [`${formatFcfa(price.unit_price)} × ${price.units} jour${price.units > 1 ? "s" : ""}`, price.subtotal],
            ["Frais ImmoAfrica (7 %)", `− ${formatFcfa(price.owner_fee)}`],
          ]}
          total={["Vous recevez", price.owner_net]}
        />
      </section>
    </li>
  );
}

/** Les demandes dont le paiement n'est pas encore autorisé ne concernent pas le propriétaire. */
export function ReceivedBookings({ bookings }: { bookings: Booking[] }) {
  const visible = bookings.filter((booking) => booking.status !== "requested" && booking.status !== "payment_failed");
  if (visible.length === 0) {
    return (
      <div className="card flex flex-col gap-3 p-6">
        <h2 className="title-section">Aucune réservation pour le moment</h2>
        <p className="text-ink-soft">Les réservations de vos biens loués à la journée apparaîtront ici.</p>
      </div>
    );
  }
  return (
    <ul className="flex flex-col gap-8">
      {visible.map((booking) => (
        <Received key={booking.id} initial={booking} />
      ))}
    </ul>
  );
}
