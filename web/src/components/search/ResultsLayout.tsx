"use client";

import { List, Map as MapIcon } from "lucide-react";
import { useState, useSyncExternalStore, type ReactNode } from "react";

const DESKTOP_QUERY = "(min-width: 1024px)";

function subscribe(onChange: () => void) {
  const media = window.matchMedia(DESKTOP_QUERY);
  media.addEventListener("change", onChange);
  return () => media.removeEventListener("change", onChange);
}

/**
 * Résultats et carte côte à côte sur grand écran. Sur téléphone, un sélecteur
 * « Liste / Carte » : la carte (lourde en 3G) ne se charge que si on la demande.
 */
export function ResultsLayout({ list, map }: { list: ReactNode; map: ReactNode }) {
  const desktop = useSyncExternalStore(
    subscribe,
    () => window.matchMedia(DESKTOP_QUERY).matches,
    () => false,
  );
  const [view, setView] = useState<"list" | "map">("list");
  const showMap = desktop || view === "map";

  const tab = (value: "list" | "map", label: string, Icon: typeof List) => (
    <button
      type="button"
      role="tab"
      aria-selected={view === value}
      onClick={() => setView(value)}
      className={`inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-full text-[15px] font-semibold transition-colors ${
        view === value ? "bg-forest text-white" : "text-ink"
      }`}
    >
      <Icon aria-hidden="true" size={18} />
      {label}
    </button>
  );

  return (
    <div className="flex flex-col gap-4">
      <div role="tablist" aria-label="Affichage des résultats" className="flex gap-1 rounded-full border border-hairline bg-surface p-1 lg:hidden">
        {tab("list", "Liste", List)}
        {tab("map", "Carte", MapIcon)}
      </div>
      <div className="grid items-start gap-6 lg:grid-cols-[1.75fr_1fr]">
        <div className={`min-w-0 ${!desktop && view === "map" ? "hidden" : ""}`}>{list}</div>
        {showMap && <div className="flex flex-col gap-2 lg:sticky lg:top-4">{map}</div>}
      </div>
    </div>
  );
}
