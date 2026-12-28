"use client";

import { useState } from "react";
import { DocumentPicker } from "@/components/DocumentPicker";
import { Badge, Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { documentError } from "@/lib/applicationForm";
import type { SessionUser } from "@/lib/session/types";
import { useServerAction } from "@/lib/useServerAction";

const STATES: Record<SessionUser["cni_review_status"], { label: string; tone: string }> = {
  not_submitted: { label: "Pas encore envoyée", tone: "bg-sand text-sand-ink" },
  pending_manual_review: { label: "En vérification", tone: "bg-ocre-tint text-ocre-ink" },
  verified: { label: "Identité confirmée", tone: "bg-forest-tint text-forest-ink" },
  rejected: { label: "À refaire", tone: "bg-terracotta-tint text-terracotta-ink" },
};

export function IdentityForm({ user }: { user: SessionUser }) {
  const { busy, error, setError, run } = useServerAction();
  const [front, setFront] = useState<File | null>(null);
  const [back, setBack] = useState<File | null>(null);
  const [replacing, setReplacing] = useState(false);
  const status = user.cni_review_status;
  const editing = status === "not_submitted" || status === "rejected" || replacing;

  function choose(set: (file: File) => void) {
    return (file: File | undefined) => {
      if (!file) return;
      const problem = documentError(file);
      setError(problem);
      if (!problem) set(file);
    };
  }

  async function submit() {
    if (!front || !back) {
      setError("Ajoutez le recto et le verso.");
      return;
    }
    const form = new FormData();
    form.set("cni_front", front);
    form.set("cni_back", back);
    if (await run(() => apiRequest("/users/me/documents", "POST", form))) {
      setReplacing(false);
      setFront(null);
      setBack(null);
    }
  }

  return (
    <section className="card flex flex-col gap-4 p-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="title-section">Vérifier mon identité</h2>
        <Badge tone={STATES[status].tone}>{STATES[status].label}</Badge>
      </div>
      <p className="text-ink-soft">
        Un membre de l’équipe compare votre CNI à votre profil. Une fois confirmée, la mention « Identité confirmée » apparaît à côté de votre nom.
      </p>
      {status === "rejected" && (
        <Notice tone="error">{user.cni_review_note ? `Message de l’équipe : « ${user.cni_review_note} »` : "Envoyez de nouvelles photos."}</Notice>
      )}
      {status === "verified" && <Notice tone="success">Votre identité est confirmée.</Notice>}
      {editing && (
        <>
          <DocumentPicker label="Recto de la CNI" file={front} onChoose={choose(setFront)} />
          <DocumentPicker label="Verso de la CNI" file={back} onChoose={choose(setBack)} />
          <p className="hint">JPG, PNG ou PDF, 8 Mo au maximum. Les quatre coins doivent être visibles.</p>
          {error && <Notice tone="error">{error}</Notice>}
          <button type="button" className="btn btn-primary self-start" disabled={busy} onClick={() => void submit()}>
            {busy ? "Envoi…" : "Envoyer pour vérification"}
          </button>
        </>
      )}
      {!editing && status === "pending_manual_review" && (
        <>
          <Notice tone="success">Vos deux photos sont bien reçues. Le résultat de la vérification s’affichera ici.</Notice>
          <button type="button" className="btn btn-secondary self-start" onClick={() => setReplacing(true)}>
            Remplacer les photos
          </button>
        </>
      )}
    </section>
  );
}
