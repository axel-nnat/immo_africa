"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import type { ApiConversation } from "@/lib/api/messages";

/** Ouvre la conversation avec une personne à propos d'une annonce, en la créant si besoin. */
export function WriteButton({ listingId, recipientId, label }: { listingId: number; recipientId: number; label: string }) {
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function open() {
    setBusy(true);
    setError(null);
    try {
      const conversation = await apiRequest<ApiConversation>("/conversations", "POST", {
        listing_id: listingId,
        recipient_id: recipientId,
      });
      router.push(`/messages?c=${conversation.id}`);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "La conversation ne s’ouvre pas. Réessayez.");
      setBusy(false);
    }
  }

  return (
    <>
      <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void open()}>
        {busy ? "Ouverture…" : label}
      </button>
      {error && <Notice tone="error">{error}</Notice>}
    </>
  );
}
