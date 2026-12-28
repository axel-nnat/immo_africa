"use client";

import Link from "next/link";
import { useRef, useState, type FormEvent } from "react";
import { WriteButton } from "@/components/messages/WriteButton";
import { ChoiceChip, Notice } from "@/components/primitives";
import type { Booking } from "@/lib/api/bookings";
import { apiRequest } from "@/lib/api/client";
import { formatFcfa, formatPhone } from "@/lib/format";
import { normalizePhone } from "@/lib/phone";

const OPERATORS = ["MTN MoMo", "Orange Money"] as const;

/** Clé unique d'une demande : un double envoi ne crée pas deux réservations. */
function newKey(): string {
  // randomUUID n'existe pas sur une page servie en http.
  return Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, "0")).join("");
}

export function BookingForm({
  listing,
  start,
  end,
  total,
  phone,
}: {
  listing: { id: number; owner_id: number | null; owner_name: string };
  start: string;
  end: string;
  total: number;
  phone: string;
}) {
  const key = useRef<string | null>(null);
  const [operator, setOperator] = useState<(typeof OPERATORS)[number]>("MTN MoMo");
  const [number, setNumber] = useState(formatPhone(phone));
  const [booking, setBooking] = useState<Booking | null>(null);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ tone: "error" | "warning"; text: string } | null>(null);

  async function run(action: () => Promise<void>, fallback: string) {
    setBusy(true);
    setMessage(null);
    try {
      await action();
    } catch (cause) {
      setMessage({ tone: "error", text: cause instanceof Error ? cause.message : fallback });
    } finally {
      setBusy(false);
    }
  }

  function authorize(event: FormEvent) {
    event.preventDefault();
    if (!normalizePhone(number)) {
      setMessage({ tone: "error", text: "Le numéro doit comporter 9 chiffres et commencer par 6." });
      return;
    }
    void run(async () => {
      key.current ??= newKey();
      setBooking(
        await apiRequest<Booking>(
          "/bookings",
          "POST",
          { listing_id: listing.id, start_at: start, end_at: end },
          { "Idempotency-Key": key.current },
        ),
      );
    }, "La demande n’a pas été envoyée. Réessayez.");
  }

  const check = () =>
    run(async () => {
      if (!booking) return;
      let current = booking;
      // L'autorisation est traitée en arrière-plan : quelques secondes suffisent d'ordinaire.
      for (let attempt = 0; attempt < 6; attempt++) {
        current = await apiRequest<Booking>(`/bookings/${booking.id}`);
        if (current.status !== "requested") break;
        await new Promise((resolve) => setTimeout(resolve, 2000));
      }
      setBooking(current);
      if (current.status === "requested") {
        setMessage({ tone: "warning", text: "L’autorisation n’est pas encore arrivée. Attendez quelques secondes, puis réessayez." });
      }
    }, "La vérification a échoué. Réessayez.");

  const cancel = () =>
    run(async () => {
      if (booking) await apiRequest(`/bookings/${booking.id}/cancel`, "POST");
      key.current = null;
      setBooking(null);
    }, "L’annulation a échoué. Réessayez.");

  if (booking?.status === "payment_failed") {
    return (
      <section className="card flex flex-col items-start gap-4 p-6">
        <h2 className="title-section">Le paiement n’a pas abouti</h2>
        <p>Rien n’a été débité et les dates sont de nouveau libres.</p>
        <button
          type="button"
          className="btn btn-primary"
          onClick={() => {
            key.current = null;
            setBooking(null);
          }}
        >
          Réessayer
        </button>
      </section>
    );
  }

  if (booking && booking.status !== "requested") {
    return (
      <section className="card flex flex-col gap-4 p-6">
        <h2 className="title-section">Demande envoyée au propriétaire</h2>
        <Notice tone="success">
          {listing.owner_name} a 24 heures pour répondre. Si la réponse est non, ou s’il n’y en a pas, le montant est débloqué.
        </Notice>
        <p>Après acceptation, vous recevez un code à présenter sur place et le numéro du propriétaire.</p>
        <div className="flex flex-wrap gap-3">
          <Link href="/mes-demandes?onglet=reservations" className="btn btn-primary">
            Voir mes réservations
          </Link>
          {listing.owner_id && <WriteButton listingId={listing.id} recipientId={listing.owner_id} label="Écrire au propriétaire" />}
        </div>
      </section>
    );
  }

  if (booking) {
    return (
      <section className="card flex flex-col gap-4 p-6">
        <h2 className="title-section">Confirmez sur votre téléphone</h2>
        <p>
          {operator} vous demande votre accord au {number} pour bloquer {formatFcfa(total)}.
        </p>
        <Notice tone="warning">
          Paiement simulé : aucun opérateur n’est encore relié au site. Aucune demande n’arrive sur votre téléphone et rien n’est débité.
        </Notice>
        <p className="text-ink-soft">Sans confirmation, la demande expire au bout de 15 minutes.</p>
        {message && <Notice tone={message.tone}>{message.text}</Notice>}
        <div className="flex flex-wrap gap-3">
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void check()}>
            {busy ? "Vérification…" : "J’ai confirmé"}
          </button>
          <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void cancel()}>
            Annuler
          </button>
        </div>
      </section>
    );
  }

  return (
    <form onSubmit={authorize} noValidate className="card flex flex-col gap-5 p-6">
      <h2 className="title-section">Paiement mobile</h2>
      <div className="flex flex-col gap-2">
        <strong className="text-[15px]">Opérateur</strong>
        <div role="group" aria-label="Opérateur" className="flex flex-wrap gap-2">
          {OPERATORS.map((name) => (
            <ChoiceChip key={name} active={operator === name} onClick={() => setOperator(name)}>
              {name}
            </ChoiceChip>
          ))}
        </div>
      </div>
      <label className="field">
        Numéro à débiter
        <input className="control font-mono" type="tel" autoComplete="tel-national" value={number} onChange={(event) => setNumber(event.target.value)} />
      </label>
      <p className="text-ink-soft">Le montant est bloqué sur votre compte. Il n’est débité que si le propriétaire accepte.</p>
      <Notice tone="warning">Paiement simulé pour le moment : aucun argent ne sera débité.</Notice>
      {message && <Notice tone={message.tone}>{message.text}</Notice>}
      <button type="submit" className="btn btn-primary self-start" disabled={busy}>
        {busy ? "Envoi…" : `Autoriser ${formatFcfa(total)}`}
      </button>
    </form>
  );
}
