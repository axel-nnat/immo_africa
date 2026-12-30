"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Notice } from "@/components/primitives";
import { getContactRequests, markContactRequestHandled, type ContactRequestItem } from "@/lib/api/contactRequests";

const DATE = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short", timeZone: "Africa/Douala" });

function whatsappReply(item: ContactRequestItem): string {
  const about = item.listing?.title ? ` au sujet de « ${item.listing.title} »` : "";
  const text = `Bonjour ${item.name}, ici l’équipe ImmoAfrica. Vous nous avez laissé votre numéro${about}. Quand êtes-vous disponible ?`;
  return `https://wa.me/${item.phone.replace(/\D/g, "")}?text=${encodeURIComponent(text)}`;
}

export function ContactRequestList() {
  const [all, setAll] = useState(false);
  const [items, setItems] = useState<ContactRequestItem[] | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<number | null>(null);

  // `version` relance le chargement après une action, sans setState synchrone dans l'effet.
  const [version, setVersion] = useState(0);

  useEffect(() => {
    let active = true;
    getContactRequests(all)
      .then((result) => {
        if (!active) return;
        setError(null);
        setItems(result.items);
      })
      .catch((cause: unknown) => {
        if (active) setError(cause instanceof Error ? cause.message : "Chargement impossible.");
      });
    return () => {
      active = false;
    };
  }, [all, version]);

  async function handled(id: number) {
    setBusyId(id);
    try {
      await markContactRequestHandled(id);
      setVersion((value) => value + 1);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’action a échoué.");
    } finally {
      setBusyId(null);
    }
  }

  return (
    <div className="flex flex-col gap-4">
      <div className="flex flex-wrap gap-3">
        <button type="button" className={`btn ${all ? "btn-secondary" : "btn-primary"}`} onClick={() => setAll(false)}>
          À rappeler
        </button>
        <button type="button" className={`btn ${all ? "btn-primary" : "btn-secondary"}`} onClick={() => setAll(true)}>
          Toutes les demandes
        </button>
      </div>

      {error && <Notice tone="error">{error}</Notice>}
      {items === null && !error && <p className="text-ink-soft">Chargement…</p>}
      {items?.length === 0 && <p className="text-ink-soft">{all ? "Aucune demande pour l’instant." : "Personne à rappeler pour l’instant."}</p>}

      <ul className="flex flex-col gap-3">
        {items?.map((item) => (
          <li key={item.id} className="card flex flex-col gap-2 p-5">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
              <strong className="text-[17px]">{item.name}</strong>
              <span className="text-sm text-ink-soft">{DATE.format(new Date(item.created_at))}</span>
            </div>
            <a href={`tel:${item.phone}`} className="link w-fit font-mono">
              {item.phone}
            </a>
            {item.listing && (
              <Link href={`/annonce/${item.listing.id}`} className="link w-fit">
                Annonce : {item.listing.title ?? `n° ${item.listing.id}`}
                {item.listing.city ? ` (${item.listing.city})` : ""}
              </Link>
            )}
            {item.message && <p className="whitespace-pre-line text-ink-soft">{item.message}</p>}
            <div className="flex flex-wrap gap-3 pt-1">
              <a href={whatsappReply(item)} target="_blank" rel="noopener noreferrer" className="btn btn-primary">
                Répondre sur WhatsApp
              </a>
              <a href={`tel:${item.phone}`} className="btn btn-secondary">
                Appeler
              </a>
              {item.handled_at === null ? (
                <button type="button" className="btn btn-secondary" disabled={busyId === item.id} onClick={() => void handled(item.id)}>
                  {busyId === item.id ? "…" : "Marquer comme traitée"}
                </button>
              ) : (
                <span className="self-center text-sm text-ink-soft">Traitée le {DATE.format(new Date(item.handled_at))}</span>
              )}
            </div>
          </li>
        ))}
      </ul>
    </div>
  );
}
