"use client";

import { LoaderCircle, MapPin, Search } from "lucide-react";
import { useState, type KeyboardEvent } from "react";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";

export interface Place {
  label: string;
  lat: number;
  lng: number;
}

/**
 * Cherche un quartier, une rue ou un repère et place le point dessus : plus
 * besoin de fouiller la carte. Le point reste déplaçable ensuite.
 */
export function LocationSearch({
  city,
  suggestion,
  onPick,
}: {
  city: string;
  suggestion: string;
  onPick: (place: Place) => void;
}) {
  const [query, setQuery] = useState("");
  const [results, setResults] = useState<Place[] | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [picked, setPicked] = useState<string | null>(null);

  async function search(text = query) {
    const value = text.trim();
    if (value.length < 2) {
      setError("Écrivez un quartier, une rue ou un repère.");
      return;
    }
    setQuery(value);
    setBusy(true);
    setError(null);
    setPicked(null);
    try {
      const params = new URLSearchParams({ q: value, ...(city ? { city } : {}) });
      const found = await apiRequest<{ results?: Place[] }>(`/geocode?${params}`);
      const list = Array.isArray(found?.results) ? found.results : [];
      setResults(list);
      // Un seul lieu trouvé : on y va directement.
      if (list.length === 1) choose(list[0]);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "La recherche a échoué.");
      setResults(null);
    } finally {
      setBusy(false);
    }
  }

  function choose(place: Place) {
    setPicked(place.label);
    onPick(place);
  }

  function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
    if (event.key === "Enter") {
      // Le champ est dans le formulaire de l'annonce : Entrée lance la recherche, pas l'envoi.
      event.preventDefault();
      void search();
    }
  }

  const hint = suggestion.trim();

  return (
    <div className="flex flex-col gap-2.5">
      <div className="flex gap-2">
        <label className="relative flex-1">
          <span className="sr-only">Chercher un lieu sur la carte</span>
          <Search aria-hidden="true" size={18} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted" />
          <input
            className="control pl-10"
            type="search"
            enterKeyHint="search"
            placeholder="Quartier, rue ou repère (ex. : Carrefour Kotto)"
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            onKeyDown={onKeyDown}
          />
        </label>
        <button type="button" className="btn btn-primary shrink-0" disabled={busy} onClick={() => void search()}>
          {busy ? <LoaderCircle aria-hidden="true" size={18} className="animate-spin" /> : <Search aria-hidden="true" size={18} />}
          <span className="hidden sm:inline">Chercher</span>
        </button>
      </div>

      {hint && query.trim() === "" && (
        <button type="button" className="link self-start text-sm" onClick={() => void search(hint)}>
          Chercher « {hint} » sur la carte
        </button>
      )}

      {error && <Notice tone="error">{error}</Notice>}

      {results && results.length === 0 && (
        <p className="text-sm text-ink-soft">
          Aucun lieu trouvé. Essayez le nom du quartier seul, ou touchez la carte pour placer le point vous-même.
        </p>
      )}

      {results && results.length > 1 && (
        <ul aria-label="Lieux trouvés" className="flex flex-col overflow-hidden rounded-[12px] border border-hairline bg-surface">
          {results.map((place) => (
            <li key={`${place.lat},${place.lng}`} className="border-t border-hairline first:border-t-0">
              <button
                type="button"
                onClick={() => choose(place)}
                aria-pressed={picked === place.label}
                className={`flex min-h-11 w-full items-center gap-2.5 px-3.5 py-2 text-left text-[15px] hover:bg-forest-tint ${
                  picked === place.label ? "bg-forest-tint font-semibold" : ""
                }`}
              >
                <MapPin aria-hidden="true" size={17} className="shrink-0 text-forest" />
                {place.label}
              </button>
            </li>
          ))}
        </ul>
      )}

      {picked && <p className="text-sm font-medium text-forest">Point placé sur « {picked} ». Faites-le glisser pour ajuster.</p>}
    </div>
  );
}
