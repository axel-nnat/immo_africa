"use client";

import { UserPlus } from "lucide-react";
import { useEffect, useState } from "react";
import { Notice } from "@/components/primitives";
import { createOwnerContact, getOwnerContacts, type OwnerContact } from "@/lib/api/ownerContacts";
import { normalizePhone } from "@/lib/phone";

/** Choix de la fiche du propriétaire (équipe) : pour savoir qui appeler quand un visiteur est intéressé. */
export function OwnerContactPicker({ value, onChange }: { value: number | null; onChange: (id: number | null) => void }) {
  const [owners, setOwners] = useState<OwnerContact[] | null>(null);
  const [adding, setAdding] = useState(false);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    let active = true;
    getOwnerContacts()
      .then((items) => active && setOwners(items))
      .catch(() => active && setOwners([]));
    return () => {
      active = false;
    };
  }, []);

  async function add() {
    const normalized = normalizePhone(phone);
    if (name.trim().length < 2) return setError("Indiquez le nom du propriétaire.");
    if (!normalized) return setError("Le numéro doit comporter 9 chiffres et commencer par 6.");
    setBusy(true);
    setError(null);
    try {
      const owner = await createOwnerContact({ name: name.trim(), phone: normalized, notes: null });
      setOwners((current) => [...(current ?? []), owner].sort((a, b) => a.name.localeCompare(b.name)));
      onChange(owner.id);
      setAdding(false);
      setName("");
      setPhone("");
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’ajout a échoué.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col gap-3 rounded-[12px] bg-sand/60 p-4">
      <div className="flex flex-wrap items-end gap-3">
        <label className="field min-w-[220px] flex-1">
          Propriétaire du bien (visible par l’équipe seulement)
          <select className="control" value={value ?? ""} onChange={(event) => onChange(event.target.value ? Number(event.target.value) : null)}>
            <option value="">{owners === null ? "Chargement…" : "Non renseigné"}</option>
            {owners?.map((owner) => (
              <option key={owner.id} value={owner.id}>
                {owner.name} · {owner.phone}
              </option>
            ))}
          </select>
        </label>
        {!adding && (
          <button type="button" className="btn btn-secondary" onClick={() => setAdding(true)}>
            <UserPlus aria-hidden="true" size={17} />
            Nouveau
          </button>
        )}
      </div>
      {adding && (
        <div className="flex flex-wrap items-end gap-3">
          <label className="field min-w-[180px] flex-1">
            Nom
            <input className="control" value={name} onChange={(event) => setName(event.target.value)} />
          </label>
          <label className="field min-w-[160px] flex-1">
            Numéro (+237)
            <input className="control" type="tel" placeholder="6 00 00 00 00" value={phone} onChange={(event) => setPhone(event.target.value)} />
          </label>
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void add()}>
            Enregistrer
          </button>
          <button type="button" className="btn btn-secondary" onClick={() => setAdding(false)}>
            Annuler
          </button>
        </div>
      )}
      {error && <Notice tone="error">{error}</Notice>}
    </div>
  );
}
