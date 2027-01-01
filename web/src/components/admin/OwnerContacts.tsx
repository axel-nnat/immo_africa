"use client";

import { Pencil, Phone, Search, Trash2, UserPlus } from "lucide-react";
import { useEffect, useState, type FormEvent } from "react";
import { SiWhatsapp } from "react-icons/si";
import { Notice } from "@/components/primitives";
import { createOwnerContact, deleteOwnerContact, getOwnerContacts, updateOwnerContact, type OwnerContact } from "@/lib/api/ownerContacts";
import { normalizePhone } from "@/lib/phone";

type Draft = { id: number | null; name: string; phone: string; notes: string };

const EMPTY: Draft = { id: null, name: "", phone: "", notes: "" };

function localPhone(phone: string): string {
  return phone.replace(/^\+237/, "").replace(/(\d)(\d{2})(\d{2})(\d{2})(\d{2})/, "$1 $2 $3 $4 $5");
}

export function OwnerContacts() {
  const [owners, setOwners] = useState<OwnerContact[] | null>(null);
  const [search, setSearch] = useState("");
  const [draft, setDraft] = useState<Draft | null>(null);
  const [confirmId, setConfirmId] = useState<number | null>(null);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);

  useEffect(() => {
    let active = true;
    const timer = window.setTimeout(() => {
      getOwnerContacts(search.trim())
        .then((items) => active && setOwners(items))
        .catch((cause: unknown) => active && setMessage({ tone: "error", text: cause instanceof Error ? cause.message : "Chargement impossible." }));
    }, 250);
    return () => {
      active = false;
      window.clearTimeout(timer);
    };
  }, [search]);

  async function save(event: FormEvent) {
    event.preventDefault();
    if (!draft) return;
    const phone = normalizePhone(draft.phone);
    if (draft.name.trim().length < 2) return setMessage({ tone: "error", text: "Indiquez le nom du propriétaire." });
    if (!phone) return setMessage({ tone: "error", text: "Le numéro doit comporter 9 chiffres et commencer par 6." });
    setBusy(true);
    setMessage(null);
    try {
      const values = { name: draft.name.trim(), phone, notes: draft.notes.trim() || null };
      const saved = draft.id === null ? await createOwnerContact(values) : await updateOwnerContact(draft.id, values);
      setOwners((current) => {
        const others = (current ?? []).filter((owner) => owner.id !== saved.id);
        return [...others, saved].sort((a, b) => a.name.localeCompare(b.name));
      });
      setDraft(null);
      setMessage({ tone: "success", text: draft.id === null ? "Propriétaire enregistré." : "Fiche mise à jour." });
    } catch (cause) {
      setMessage({ tone: "error", text: cause instanceof Error ? cause.message : "L’enregistrement a échoué." });
    } finally {
      setBusy(false);
    }
  }

  async function remove(id: number) {
    setBusy(true);
    setMessage(null);
    try {
      await deleteOwnerContact(id);
      setOwners((current) => current?.filter((owner) => owner.id !== id) ?? null);
      setConfirmId(null);
      setMessage({ tone: "success", text: "Fiche supprimée. Les annonces restent en ligne." });
    } catch (cause) {
      setMessage({ tone: "error", text: cause instanceof Error ? cause.message : "La suppression a échoué." });
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col gap-5">
      <div className="flex flex-wrap items-end gap-3">
        <label className="relative min-w-[220px] flex-1">
          <span className="sr-only">Chercher un propriétaire</span>
          <Search aria-hidden="true" size={18} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted" />
          <input className="control pl-10" type="search" placeholder="Nom ou numéro" value={search} onChange={(event) => setSearch(event.target.value)} />
        </label>
        {!draft && (
          <button type="button" className="btn btn-primary" onClick={() => setDraft(EMPTY)}>
            <UserPlus aria-hidden="true" size={18} />
            Nouveau propriétaire
          </button>
        )}
      </div>

      {draft && (
        <form onSubmit={save} noValidate className="card flex flex-col gap-4 p-5">
          <strong>{draft.id === null ? "Nouveau propriétaire" : "Modifier la fiche"}</strong>
          <div className="grid gap-4 sm:grid-cols-2">
            <label className="field">
              Nom
              <input className="control" value={draft.name} onChange={(event) => setDraft({ ...draft, name: event.target.value })} />
            </label>
            <label className="field">
              Numéro (+237)
              <input className="control" type="tel" placeholder="6 00 00 00 00" value={draft.phone} onChange={(event) => setDraft({ ...draft, phone: event.target.value })} />
            </label>
            <label className="field sm:col-span-2">
              Notes (facultatif)
              <textarea className="control min-h-20" maxLength={2000} placeholder="Ex. : préfère les appels le soir, commission convenue…" value={draft.notes} onChange={(event) => setDraft({ ...draft, notes: event.target.value })} />
            </label>
          </div>
          <div className="flex gap-3">
            <button type="submit" className="btn btn-primary" disabled={busy}>
              Enregistrer
            </button>
            <button type="button" className="btn btn-secondary" onClick={() => setDraft(null)}>
              Annuler
            </button>
          </div>
        </form>
      )}

      {message && <Notice tone={message.tone}>{message.text}</Notice>}
      {owners === null && !message && <p className="text-ink-soft">Chargement…</p>}
      {owners?.length === 0 && (
        <p className="text-ink-soft">{search ? "Aucun propriétaire ne correspond." : "Aucune fiche pour l’instant. Ajoutez les propriétaires qui vous confient leurs biens."}</p>
      )}

      <ul className="flex flex-col gap-3">
        {owners?.map((owner) => (
          <li key={owner.id} className="card flex flex-col gap-3 p-5">
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div className="flex flex-col">
                <strong className="text-[17px]">{owner.name}</strong>
                <span className="font-mono text-[15px] text-ink-soft">{localPhone(owner.phone)}</span>
              </div>
              <span className="rounded-full bg-sand px-3 py-1 text-xs font-semibold text-sand-ink">
                {owner.listings_count} annonce{owner.listings_count > 1 ? "s" : ""}
              </span>
            </div>
            {owner.notes && <p className="whitespace-pre-line text-[15px] text-ink-soft">{owner.notes}</p>}
            {confirmId === owner.id ? (
              <div className="flex flex-wrap items-center gap-3 rounded-[12px] bg-terracotta-tint p-3">
                <span className="text-[15px] font-medium text-terracotta-ink">Supprimer cette fiche ? Les annonces restent en ligne.</span>
                <button type="button" className="btn btn-danger min-h-10" disabled={busy} onClick={() => void remove(owner.id)}>
                  Supprimer
                </button>
                <button type="button" className="btn btn-secondary min-h-10" onClick={() => setConfirmId(null)}>
                  Annuler
                </button>
              </div>
            ) : (
              <div className="flex flex-wrap gap-2">
                <a href={`tel:${owner.phone}`} className="btn btn-secondary min-h-10 py-2">
                  <Phone aria-hidden="true" size={16} />
                  Appeler
                </a>
                <a href={`https://wa.me/${owner.phone.replace(/\D/g, "")}`} target="_blank" rel="noopener noreferrer" className="btn btn-secondary min-h-10 py-2">
                  <SiWhatsapp aria-hidden="true" size={16} />
                  WhatsApp
                </a>
                <button type="button" className="btn btn-secondary min-h-10 py-2" onClick={() => setDraft({ id: owner.id, name: owner.name, phone: localPhone(owner.phone), notes: owner.notes ?? "" })}>
                  <Pencil aria-hidden="true" size={16} />
                  Modifier
                </button>
                <button type="button" className="btn btn-secondary min-h-10 py-2 sm:ml-auto" aria-label={`Supprimer la fiche de ${owner.name}`} onClick={() => setConfirmId(owner.id)}>
                  <Trash2 aria-hidden="true" size={16} />
                </button>
              </div>
            )}
          </li>
        ))}
      </ul>
    </div>
  );
}
