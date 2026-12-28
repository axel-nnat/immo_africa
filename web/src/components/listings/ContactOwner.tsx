"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { apiRequest } from "@/lib/api/client";
import type { ApiConversation } from "@/lib/api/messages";
import { useSession } from "@/components/layout/SessionProvider";
import { Notice } from "@/components/primitives";

export function ContactOwner({
  listingId,
  ownerId,
  secondary = false,
}: {
  listingId: number;
  ownerId: number;
  /** Vrai quand un autre bouton est mis en avant à côté. */
  secondary?: boolean;
}) {
  const router = useRouter();
  const { user, ready } = useSession();
  const [open, setOpen] = useState(false);
  const [text, setText] = useState("Bonjour, ce bien est-il toujours disponible ?");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const askClass = `btn ${secondary ? "btn-secondary" : "btn-primary"}`;

  if (!ready) {
    return (
      <button type="button" className={askClass} disabled>
        Poser une question
      </button>
    );
  }
  if (!user) {
    return (
      <>
        <Link href={`/connexion?next=${encodeURIComponent(`/annonce/${listingId}`)}`} className={askClass}>
          Poser une question
        </Link>
        <p className="hint">Vous vous connectez d’abord avec votre numéro de téléphone.</p>
      </>
    );
  }
  if (user.id === ownerId) {
    return (
      <>
        <Link href={`/publier/${listingId}`} className="btn btn-secondary">
          Modifier mon annonce
        </Link>
        <p className="hint">C’est votre annonce : les visiteurs voient ici un bouton pour vous écrire.</p>
      </>
    );
  }

  async function submit(event: FormEvent) {
    event.preventDefault();
    if (!text.trim()) {
      setError("Écrivez votre question.");
      return;
    }
    setBusy(true);
    setError(null);
    try {
      const conversation = await apiRequest<ApiConversation>("/conversations", "POST", {
        listing_id: listingId,
        recipient_id: ownerId,
      });
      await apiRequest(`/conversations/${conversation.id}/messages`, "POST", { type: "text", content: text.trim() });
      router.push(`/messages?c=${conversation.id}`);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Le message n’a pas été envoyé.");
      setBusy(false);
    }
  }

  if (!open) {
    return (
      <button type="button" className={askClass} onClick={() => setOpen(true)}>
        Poser une question
      </button>
    );
  }
  return (
    <form onSubmit={submit} className="flex flex-col gap-3">
      <label className="field">
        Votre question
        <textarea className="control" rows={4} maxLength={4000} value={text} onChange={(event) => setText(event.target.value)} />
      </label>
      {error && <Notice tone="error">{error}</Notice>}
      <button type="submit" className="btn btn-primary" disabled={busy}>
        {busy ? "Envoi…" : "Envoyer au propriétaire"}
      </button>
    </form>
  );
}
