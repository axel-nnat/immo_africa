"use client";

import { useState } from "react";

/** Bouton dont l'effet est définitif : demande une confirmation sur place. */
export function ConfirmAction({
  label,
  question,
  confirmLabel,
  tone,
  busy,
  onConfirm,
}: {
  label: string;
  question: string;
  confirmLabel: string;
  tone: "primary" | "danger";
  busy: boolean;
  onConfirm: () => void;
}) {
  const [asking, setAsking] = useState(false);
  const className = tone === "primary" ? "btn btn-primary" : "btn btn-danger";

  if (!asking) {
    return (
      <button type="button" className={className} disabled={busy} onClick={() => setAsking(true)}>
        {label}
      </button>
    );
  }
  return (
    <div role="group" aria-label={question} className="flex w-full flex-col gap-3 rounded-[10px] bg-sand p-4">
      <p className="font-medium">{question}</p>
      <div className="flex flex-wrap gap-3">
        <button type="button" autoFocus className="btn btn-secondary" disabled={busy} onClick={() => setAsking(false)}>
          Annuler
        </button>
        <button
          type="button"
          className={className}
          disabled={busy}
          onClick={() => {
            setAsking(false);
            onConfirm();
          }}
        >
          {confirmLabel}
        </button>
      </div>
    </div>
  );
}
