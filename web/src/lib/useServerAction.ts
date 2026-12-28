"use client";

import { useRouter } from "next/navigation";
import { useState, useTransition } from "react";

/** Lance une action, puis relit la page : le serveur reste la seule source de l'état affiché. */
export function useServerAction() {
  const router = useRouter();
  const [sending, setSending] = useState(false);
  const [refreshing, startRefresh] = useTransition();
  const [error, setError] = useState<string | null>(null);

  const refresh = () => startRefresh(() => router.refresh());

  async function run(action: () => Promise<unknown>): Promise<boolean> {
    setSending(true);
    setError(null);
    try {
      await action();
      refresh();
      return true;
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’action a échoué. Réessayez.");
      return false;
    } finally {
      setSending(false);
    }
  }

  return { busy: sending || refreshing, error, setError, run, refresh };
}
