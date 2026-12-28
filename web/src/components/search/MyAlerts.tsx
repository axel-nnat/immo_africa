"use client";

import Link from "next/link";
import { useState } from "react";
import { Badge, Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { describeCriteria, searchHref, type SavedSearch } from "@/lib/savedSearch";

export function MyAlerts({ initial }: { initial: SavedSearch[] }) {
  const [searches, setSearches] = useState(initial);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function run(action: () => Promise<SavedSearch[]>) {
    setBusy(true);
    setError(null);
    try {
      setSearches(await action());
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’action a échoué. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  const toggle = (search: SavedSearch) =>
    run(async () => {
      const updated = await apiRequest<SavedSearch>(`/saved-searches/${search.id}`, "PUT", { is_active: !search.is_active });
      return searches.map((item) => (item.id === search.id ? updated : item));
    });

  const remove = (search: SavedSearch) =>
    run(async () => {
      await apiRequest(`/saved-searches/${search.id}`, "DELETE");
      return searches.filter((item) => item.id !== search.id);
    });

  return (
    <section className="card flex flex-col gap-4 p-6">
      <h2 className="title-section">Mes recherches enregistrées</h2>
      <p className="text-ink-soft">Nous vous prévenons par SMS dès qu’une nouvelle annonce correspond. Cinq alertes actives au maximum.</p>
      {error && <Notice tone="error">{error}</Notice>}
      {searches.length === 0 ? (
        <p>Vous n’avez pas d’alerte.</p>
      ) : (
        <ul className="flex flex-col">
          {searches.map((search) => {
            const description = describeCriteria(search.criteria);
            return (
              <li key={search.id} className="flex flex-wrap items-center justify-between gap-3 border-t border-hairline py-4">
                <div className="flex min-w-0 flex-col items-start gap-1.5">
                  <Link href={searchHref(search.criteria)} className="link">
                    {search.name || description}
                  </Link>
                  {search.name && search.name !== description && <span className="text-[15px] text-ink-soft">{description}</span>}
                  {!search.is_active && <Badge tone="bg-sand text-sand-ink">En pause</Badge>}
                </div>
                <div className="flex flex-wrap gap-3">
                  <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void toggle(search)}>
                    {search.is_active ? "Mettre en pause" : "Réactiver"}
                  </button>
                  <button type="button" className="btn btn-danger" disabled={busy} onClick={() => void remove(search)}>
                    Supprimer
                  </button>
                </div>
              </li>
            );
          })}
        </ul>
      )}
      <Link href="/recherche" className="btn btn-secondary self-start">
        Nouvelle recherche
      </Link>
    </section>
  );
}
