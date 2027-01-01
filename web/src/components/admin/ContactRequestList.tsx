"use client";

import { Phone, StickyNote } from "lucide-react";
import Link from "next/link";
import { useEffect, useState } from "react";
import { SiWhatsapp } from "react-icons/si";
import { Notice } from "@/components/primitives";
import {
  CONTACT_STATUSES,
  getContactRequests,
  updateContactRequest,
  type ContactFilter,
  type ContactRequestItem,
  type ContactStatus,
} from "@/lib/api/contactRequests";

const DATE = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short", timeZone: "Africa/Douala" });

const FILTERS: { value: ContactFilter; label: string }[] = [
  { value: "open", label: "À traiter" },
  { value: "closed", label: "Terminées" },
  { value: "all", label: "Toutes" },
];

function whatsappReply(item: ContactRequestItem): string {
  const about = item.listing?.title ? ` au sujet de « ${item.listing.title} »` : "";
  const text = `Bonjour ${item.name}, ici l’équipe ImmoAfrica. Vous nous avez laissé votre numéro${about}. Quand êtes-vous disponible ?`;
  return `https://wa.me/${item.phone.replace(/\D/g, "")}?text=${encodeURIComponent(text)}`;
}

function ContactCard({ item, onSaved }: { item: ContactRequestItem; onSaved: (item: ContactRequestItem) => void }) {
  const [note, setNote] = useState(item.note ?? "");
  const [editing, setEditing] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const status = CONTACT_STATUSES.find((option) => option.value === item.status) ?? CONTACT_STATUSES[0];

  async function save(changes: { status?: ContactStatus; note?: string | null }) {
    setBusy(true);
    setError(null);
    try {
      await updateContactRequest(item.id, changes);
      onSaved({ ...item, ...changes });
      setEditing(false);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’enregistrement a échoué.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <li className="card flex flex-col gap-3 p-5">
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div className="flex flex-col">
          <strong className="text-[17px]">{item.name}</strong>
          <a href={`tel:${item.phone}`} className="link w-fit font-mono text-[15px]">
            {item.phone}
          </a>
        </div>
        <div className="flex flex-col items-end gap-1">
          <span className={`rounded-full px-3 py-1 text-xs font-semibold ${status.tone}`}>{status.label}</span>
          <span className="text-xs text-ink-soft">{DATE.format(new Date(item.created_at))}</span>
        </div>
      </div>

      {item.listing && (
        <Link href={`/annonce/${item.listing.id}`} className="link w-fit text-[15px]">
          Annonce : {item.listing.title ?? `n° ${item.listing.id}`}
          {item.listing.city ? ` (${item.listing.city})` : ""}
        </Link>
      )}
      {item.message && <p className="whitespace-pre-line text-ink-soft">« {item.message} »</p>}

      {editing ? (
        <div className="flex flex-col gap-2">
          <label className="field">
            Note
            <textarea className="control min-h-20" maxLength={2000} value={note} onChange={(event) => setNote(event.target.value)} placeholder="Ex. : veut 2 chambres, budget 80 000, visite samedi" />
          </label>
          <div className="flex gap-2">
            <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void save({ note: note.trim() || null })}>
              Enregistrer
            </button>
            <button type="button" className="btn btn-secondary" onClick={() => setEditing(false)}>
              Annuler
            </button>
          </div>
        </div>
      ) : (
        item.note && (
          <p className="flex items-start gap-2 rounded-[10px] bg-ocre-tint/60 px-3 py-2 text-[15px]">
            <StickyNote aria-hidden="true" size={16} className="mt-0.5 shrink-0 text-ocre-ink" />
            <span className="whitespace-pre-line">{item.note}</span>
          </p>
        )
      )}
      {error && <Notice tone="error">{error}</Notice>}

      <div className="flex flex-wrap items-center gap-2">
        <a href={whatsappReply(item)} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp min-h-10 py-2">
          <SiWhatsapp aria-hidden="true" size={16} />
          WhatsApp
        </a>
        <a href={`tel:${item.phone}`} className="btn btn-secondary min-h-10 py-2">
          <Phone aria-hidden="true" size={16} />
          Appeler
        </a>
        {!editing && (
          <button type="button" className="btn btn-secondary min-h-10 py-2" onClick={() => setEditing(true)}>
            <StickyNote aria-hidden="true" size={16} />
            {item.note ? "Modifier la note" : "Ajouter une note"}
          </button>
        )}
        <label className="ml-auto flex items-center gap-2 text-sm font-medium">
          <span className="sr-only sm:not-sr-only">Étape</span>
          <select
            className="control min-h-10 w-auto py-1.5"
            value={item.status}
            disabled={busy}
            onChange={(event) => void save({ status: event.target.value as ContactStatus })}
          >
            {CONTACT_STATUSES.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        </label>
      </div>
    </li>
  );
}

export function ContactRequestList() {
  const [filter, setFilter] = useState<ContactFilter>("open");
  const [items, setItems] = useState<ContactRequestItem[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    getContactRequests(filter)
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
  }, [filter]);

  return (
    <div className="flex flex-col gap-4">
      <div role="group" aria-label="Filtrer les demandes" className="flex flex-wrap gap-2">
        {FILTERS.map((option) => (
          <button
            key={option.value}
            type="button"
            aria-pressed={filter === option.value}
            className={`btn ${filter === option.value ? "btn-primary" : "btn-secondary"}`}
            onClick={() => setFilter(option.value)}
          >
            {option.label}
          </button>
        ))}
      </div>

      {error && <Notice tone="error">{error}</Notice>}
      {items === null && !error && <p className="text-ink-soft">Chargement…</p>}
      {items?.length === 0 && (
        <p className="text-ink-soft">{filter === "open" ? "Personne à rappeler pour l’instant." : "Aucune demande ici pour l’instant."}</p>
      )}

      <ul className="flex flex-col gap-3">
        {items?.map((item) => (
          <ContactCard
            key={item.id}
            item={item}
            onSaved={(saved) => setItems((current) => current?.map((entry) => (entry.id === saved.id ? saved : entry)) ?? null)}
          />
        ))}
      </ul>
    </div>
  );
}
