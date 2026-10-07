"use client";

import { useEffect, useState } from "react";

export function OfflineStatus() {
  const [online, setOnline] = useState(true);

  useEffect(() => {
    const update = () => setOnline(navigator.onLine);
    update();
    window.addEventListener("online", update);
    window.addEventListener("offline", update);

    if ("serviceWorker" in navigator && window.isSecureContext) {
      void navigator.serviceWorker.register("/sw.js", { scope: "/" }).catch((error: unknown) => {
        console.error("Impossible d’enregistrer le service worker ImmoAfrica.", error);
      });
    }

    return () => {
      window.removeEventListener("online", update);
      window.removeEventListener("offline", update);
    };
  }, []);

  if (online) return null;

  return (
    <div
      className="sticky top-0 z-50 bg-terracotta px-4 py-2 text-center text-sm font-medium text-white"
      role="status"
      aria-live="polite"
    >
      Mode hors-ligne actif — affichage des annonces récemment enregistrées.
    </div>
  );
}
