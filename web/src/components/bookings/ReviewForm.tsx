"use client";

import { useState } from "react";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";

/** Avis après un séjour : une note de 1 à 5 et un mot facultatif. */
export function ReviewForm({ bookingId, done }: { bookingId: number; done: boolean }) {
  const [rating, setRating] = useState(0);
  const [comment, setComment] = useState("");
  const [sent, setSent] = useState(done);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  if (sent) return <Notice tone="success">Merci, votre avis est envoyé.</Notice>;

  async function submit() {
    if (rating === 0) {
      setError("Choisissez une note de 1 à 5 étoiles.");
      return;
    }
    setBusy(true);
    setError(null);
    try {
      await apiRequest(`/bookings/${bookingId}/reviews`, "POST", { rating, comment: comment.trim() || null });
      setSent(true);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Votre avis n’a pas été envoyé. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col gap-3">
      <strong>Votre note</strong>
      <div role="group" aria-label="Votre note" className="flex gap-1">
        {[1, 2, 3, 4, 5].map((value) => (
          <button
            key={value}
            type="button"
            aria-label={`${value} étoile${value > 1 ? "s" : ""}`}
            aria-pressed={value === rating}
            onClick={() => setRating(value)}
            className={`grid h-11 w-11 place-items-center ${value <= rating ? "text-ocre" : "text-hairline"}`}
          >
            <svg aria-hidden="true" viewBox="0 0 24 24" className="h-8 w-8" fill="currentColor" stroke="#8a6420" strokeWidth="1">
              <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5-5.9-3.2-5.9 3.2 1.2-6.5L2.5 9.4l6.6-.9z" />
            </svg>
          </button>
        ))}
      </div>
      <label className="field">
        Votre avis
        <textarea
          className="control"
          rows={3}
          maxLength={2000}
          placeholder="Ce qui s’est bien passé, ce qui peut être amélioré"
          value={comment}
          onChange={(event) => setComment(event.target.value)}
        />
      </label>
      {error && <Notice tone="error">{error}</Notice>}
      <button type="button" className="btn btn-primary self-start" disabled={busy} onClick={() => void submit()}>
        Envoyer mon avis
      </button>
    </div>
  );
}
