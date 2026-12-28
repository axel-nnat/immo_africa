"use client";

import { useState } from "react";
import { ConfirmAction } from "@/components/applications/ConfirmAction";
import { Notice } from "@/components/primitives";
import type { CniSide, PendingIdentity } from "@/lib/api/admin";
import { apiRequest } from "@/lib/api/client";
import { formatDate, formatPhone } from "@/lib/format";
import type { UserRole } from "@/lib/session/types";

const CHECKS = [
  "Le nom correspond au profil",
  "La photo est nette et les quatre coins sont visibles",
  "La carte n’est pas expirée",
  "Le recto et le verso viennent de la même carte",
];

const ROLES: Record<UserRole, string> = { seeker: "Locataire", owner: "Propriétaire", agent: "Agent", admin: "Administrateur" };

function Side({ identity, side }: { identity: PendingIdentity; side: CniSide }) {
  const [shown, setShown] = useState(false);
  const url = `/api/backend/admin/users/${identity.id}/cni/${side}`;
  const label = side === "recto" ? "Recto" : "Verso";
  const type = identity.files[side];
  const frame = "grid aspect-[8/5] w-full place-items-center overflow-hidden rounded-xl border border-hairline bg-sand p-3 text-center";

  return (
    <figure className="flex min-w-0 flex-col gap-2">
      {type === null && <div className={frame}>Ce fichier n’est plus disponible. Demandez de nouvelles photos.</div>}
      {type === "pdf" && (
        <div className={frame}>
          <a href={url} target="_blank" rel="noreferrer" className="btn btn-secondary">
            Ouvrir le PDF
          </a>
        </div>
      )}
      {type === "image" &&
        (shown ? (
          <a href={url} target="_blank" rel="noreferrer" className={`${frame} p-0`}>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={url} alt={`${label} de la CNI`} className="h-full w-full object-contain" />
          </a>
        ) : (
          // La consultation est enregistrée : l'image ne se charge que sur demande.
          <div className={frame}>
            <button type="button" className="btn btn-secondary" onClick={() => setShown(true)}>
              Afficher le {side}
            </button>
          </div>
        ))}
      <figcaption className="text-[15px] text-ink-soft">{label}</figcaption>
    </figure>
  );
}

function IdentityCard({ identity, onDone }: { identity: PendingIdentity; onDone: (message: string) => void }) {
  const [checked, setChecked] = useState<string[]>([]);
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const name = identity.name ?? "Nom non renseigné";

  async function review(approve: boolean) {
    if (approve && checked.length < CHECKS.length) return setError("Cochez les quatre points avant de confirmer.");
    if (!approve && !note.trim()) return setError("Écrivez à la personne ce qu’il faut refaire.");
    setBusy(true);
    setError(null);
    try {
      await apiRequest(`/admin/users/${identity.id}/cni-review`, "POST", { approve, note: note.trim() || null });
      onDone(approve ? `Identité confirmée : ${name}.` : `Nouvelles photos demandées à ${name}.`);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "La décision n’a pas été enregistrée. Réessayez.");
      setBusy(false);
    }
  }

  return (
    <li className="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
      <section aria-label={name} className="card flex min-w-0 flex-col gap-5 p-6">
        <h2 className="title-section">{name}</h2>
        <div className="grid gap-4 sm:grid-cols-2">
          <Side identity={identity} side="recto" />
          <Side identity={identity} side="verso" />
        </div>
        <fieldset className="flex flex-col gap-1">
          <legend className="pb-1 font-semibold">Points à contrôler</legend>
          {CHECKS.map((check) => (
            <label key={check} className="flex min-h-11 items-center gap-3">
              <input
                type="checkbox"
                className="h-5 w-5 accent-forest"
                checked={checked.includes(check)}
                onChange={() => {
                  setError(null);
                  setChecked(checked.includes(check) ? checked.filter((item) => item !== check) : [...checked, check]);
                }}
              />
              {check}
            </label>
          ))}
        </fieldset>
        <label className="field">
          Message en cas de refus
          <textarea
            className="control"
            rows={2}
            maxLength={500}
            placeholder="Ex. : la photo du verso est floue"
            value={note}
            onChange={(event) => setNote(event.target.value)}
          />
        </label>
        {error && <Notice tone="error">{error}</Notice>}
        <div className="flex flex-wrap gap-3">
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void review(true)}>
            Confirmer l’identité
          </button>
          <ConfirmAction
            label="Refuser et demander de nouvelles photos"
            question={`Refuser les photos de ${name} ? Votre message s’affichera dans son profil.`}
            confirmLabel="Oui, refuser"
            tone="danger"
            busy={busy}
            onConfirm={() => void review(false)}
          />
        </div>
      </section>
      <section className="card flex flex-col gap-4 p-6">
        <h3 className="font-serif text-xl font-semibold">Profil déclaré</h3>
        <dl className="flex flex-col gap-2.5 text-[15px]">
          {(
            [
              ["Nom", name],
              ["Ville", identity.city ?? "Non renseignée"],
              ["Rôle", identity.role ? ROLES[identity.role] : "À choisir"],
              ["Téléphone", formatPhone(identity.phone)],
              ["Reçu le", identity.submitted_at ? formatDate(identity.submitted_at) : "Date inconnue"],
            ] as const
          ).map(([label, value]) => (
            <div key={label} className="flex justify-between gap-3">
              <dt className="text-ink-soft">{label}</dt>
              <dd className="text-right font-semibold">{value}</dd>
            </div>
          ))}
        </dl>
        <p className="hint">Chaque consultation d’une CNI est enregistrée avec votre nom.</p>
      </section>
    </li>
  );
}

export function IdentityQueue({ initial }: { initial: PendingIdentity[] }) {
  const [identities, setIdentities] = useState(initial);
  const [message, setMessage] = useState<string | null>(null);

  return (
    <>
      {message && <Notice tone="success">{message}</Notice>}
      {identities.length === 0 ? (
        <div className="card p-6">
          <p>Aucune identité à vérifier pour le moment.</p>
        </div>
      ) : (
        <ul className="flex flex-col gap-10">
          {identities.map((identity) => (
            <IdentityCard
              key={identity.id}
              identity={identity}
              onDone={(text) => {
                setMessage(text);
                setIdentities((current) => current.filter((item) => item.id !== identity.id));
              }}
            />
          ))}
        </ul>
      )}
    </>
  );
}
