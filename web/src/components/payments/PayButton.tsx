"use client";

import { useState } from "react";
import { Notice } from "@/components/primitives";
import { answerSimulated, checkoutUrl, paymentError, readPayment, type Payment } from "@/lib/api/payments";
import { formatFcfa } from "@/lib/format";

/** Bouton « Payer », puis confirmation sur place. `onPaid` est appelé une fois le paiement confirmé. */
export function PayButton({
  label,
  open,
  onPaid,
  disabled = false,
}: {
  label: string;
  open: () => Promise<Payment>;
  onPaid: () => void | Promise<void>;
  disabled?: boolean;
}) {
  const [payment, setPayment] = useState<Payment | null>(null);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<string | null>(null);

  async function run(action: () => Promise<Payment>) {
    setBusy(true);
    setMessage(null);
    try {
      const updated = await action();
      if (updated.status === "succeeded") {
        await onPaid();
        setPayment(null);
      } else {
        setPayment(updated.status === "pending" ? updated : null);
        if (payment || updated.status !== "pending") setMessage(updated.message);
      }
    } catch (cause) {
      setMessage(paymentError(cause));
    } finally {
      setBusy(false);
    }
  }

  if (!payment) {
    return (
      <>
        {message && <Notice tone="error">{message}</Notice>}
        <button type="button" className="btn btn-primary self-start" disabled={busy || disabled} onClick={() => void run(open)}>
          {busy ? "Ouverture…" : label}
        </button>
      </>
    );
  }

  const url = checkoutUrl(payment);
  return (
    <div role="group" aria-label="Confirmer le paiement" className="flex flex-col gap-3 rounded-[10px] bg-sand p-4">
      <strong>Confirmez le paiement de {formatFcfa(payment.amount)}</strong>
      {payment.simulated ? (
        <p>Paiement simulé : aucun opérateur n’est encore relié au site et aucun argent ne sera débité.</p>
      ) : (
        <p>Ouvrez la page de paiement, validez avec votre code secret, puis revenez ici.</p>
      )}
      {message && <Notice tone="warning">{message}</Notice>}
      <div className="flex flex-wrap gap-3">
        {payment.simulated ? (
          <>
            <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void run(() => answerSimulated(payment, true))}>
              J’ai confirmé
            </button>
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void run(() => answerSimulated(payment, false))}>
              Annuler
            </button>
          </>
        ) : (
          <>
            {url && (
              <a href={url} target="_blank" rel="noreferrer" className="btn btn-primary">
                Ouvrir la page de paiement
              </a>
            )}
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void run(() => readPayment(payment))}>
              J’ai payé
            </button>
          </>
        )}
      </div>
    </div>
  );
}
