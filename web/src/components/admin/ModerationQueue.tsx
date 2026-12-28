"use client";

import { useEffect, useState } from "react";
import { Notice } from "@/components/primitives";
import { PinIcon } from "@/components/search/PinIcon";
import { getModerationQueue, submitModerationDecision } from "@/lib/api/moderation";
import type { ModerationDecision, ModerationListing } from "@/lib/api/moderation";
import { photoUrl } from "@/lib/api/listings";
import { formatFcfa, formatPricePeriodSuffix } from "@/lib/format";

const REASONS = [
  ["fraud_suspected", "Suspicion de fraude"],
  ["title_unverifiable", "Titre foncier non vérifiable"],
  ["incomplete_information", "Informations incomplètes"],
  ["inappropriate_content", "Contenu inapproprié"],
  ["duplicate_listing", "Annonce en double"],
  ["unrealistic_price", "Prix irréaliste"],
  ["other", "Autre motif"],
] as const;

const DONE: Record<ModerationDecision, string> = {
  approve: "Annonce approuvée : elle est en ligne.",
  reject: "Annonce rejetée : le propriétaire voit votre message.",
  "request-correction": "Correction demandée : le propriétaire voit votre message.",
};

const SLA_TONES = {
  ok: "bg-forest-tint text-forest-ink",
  warning: "bg-ocre-tint text-ocre-ink",
  breached: "bg-terracotta-tint text-terracotta-ink",
};

function duration(minutes: number): string {
  const total = Math.max(0, Math.round(minutes));
  if (total < 60) return `${total} min`;
  if (total < 48 * 60) return `${Math.floor(total / 60)} h ${String(total % 60).padStart(2, "0")}`;
  return `${Math.floor(total / (24 * 60))} jours`;
}

function slaLabel(sla: NonNullable<ModerationListing["sla"]>): string {
  if (sla.state === "breached") return `En retard, reçue il y a ${duration(sla.elapsed_minutes)}`;
  return `Encore ${duration(sla.remaining_minutes)}`;
}

function ReviewPanel({
  listing,
  busy,
  onDecide,
}: {
  listing: ModerationListing;
  busy: boolean;
  onDecide: (decision: ModerationDecision, data: { reason_code?: string; message?: string }) => void;
}) {
  const [reason, setReason] = useState<string>(REASONS[0][0]);
  const [message, setMessage] = useState("");
  const [error, setError] = useState<string | null>(null);
  const photos = listing.photo_urls.map(photoUrl).filter((url) => url !== null);
  const preparing = listing.photo_urls.length - photos.length - listing.media.failed_count;
  const place = [listing.neighborhood, listing.city].filter(Boolean).join(", ") || "Localisation non communiquée";
  const risk = listing.flags.reduce((sum, flag) => sum + flag.points, 0);

  function decide(decision: ModerationDecision) {
    if (decision === "approve") {
      onDecide(decision, {});
      return;
    }
    if (message.trim().length < 5) {
      setError("Écrivez au moins 5 caractères au propriétaire.");
      return;
    }
    setError(null);
    onDecide(decision, { ...(decision === "reject" ? { reason_code: reason } : {}), message: message.trim() });
  }

  return (
    <article className="card flex min-w-0 flex-col gap-4 p-6">
      {photos.length > 0 ? (
        <ul aria-label="Photos de l’annonce" className="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
          {photos.map((url, index) => (
            <li key={url} className={index === 0 ? "col-span-full" : ""}>
              <a href={url} target="_blank" rel="noreferrer" aria-label={`Ouvrir la photo ${index + 1} en grand`}>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={url}
                  alt={`Photo ${index + 1}`}
                  className={`w-full rounded-[10px] bg-hairline object-cover ${index === 0 ? "aspect-[21/9]" : "aspect-[4/3]"}`}
                />
              </a>
            </li>
          ))}
        </ul>
      ) : (
        <Notice tone="warning">Aucune photo à afficher.</Notice>
      )}
      <div className="flex flex-wrap justify-between gap-3">
        <div className="flex flex-col gap-1.5">
          <h2 className="font-serif text-[26px] font-semibold leading-tight">{listing.title || "Sans titre"}</h2>
          {listing.landmark && (
            <span className="inline-flex items-center gap-1.5 text-[15px]">
              <PinIcon />
              {listing.landmark}
            </span>
          )}
          <span className="text-ink-soft">
            {place} · {listing.photo_urls.length} photo{listing.photo_urls.length > 1 ? "s" : ""}
            {listing.video_url ? ", vidéo présente" : ""}
          </span>
          <span className="text-ink-soft">Déposée par {listing.owner.name ?? `le compte n° ${listing.owner.id}`}</span>
        </div>
        <div className="flex flex-col items-start gap-2 sm:items-end">
          <span className="font-mono text-lg font-semibold">
            {formatFcfa(listing.price)} {formatPricePeriodSuffix(listing.price_period as "month" | "day" | "one_time")}
          </span>
          {listing.sla && (
            <span className={`rounded-full px-[11px] py-1 text-[13px] font-semibold ${SLA_TONES[listing.sla.state]}`}>
              {slaLabel(listing.sla)}
            </span>
          )}
        </div>
      </div>
      <p className="whitespace-pre-wrap text-ink-soft">{listing.description || "Aucune description."}</p>

      {preparing > 0 && (
        <Notice tone="warning">
          {preparing} photo(s) encore en préparation. L’approbation sera possible une fois ce traitement terminé.
        </Notice>
      )}
      {listing.media.failed_count > 0 && <Notice tone="warning">{listing.media.failed_count} fichier(s) illisible(s).</Notice>}
      {listing.flags.length > 0 ? (
        <div>
          <strong>Signaux de risque : {risk} points</strong>
          <ul className="mt-1 list-disc pl-5 text-ink-soft">
            {listing.flags.map((flag) => (
              <li key={flag.code}>
                {flag.label_fr} (+{flag.points})
              </li>
            ))}
          </ul>
        </div>
      ) : (
        <Notice tone="success">Aucun signal de risque détecté.</Notice>
      )}

      <label className="field">
        Motif en cas de rejet
        <select className="control" value={reason} onChange={(event) => setReason(event.target.value)}>
          {REASONS.map(([code, label]) => (
            <option key={code} value={code}>
              {label}
            </option>
          ))}
        </select>
      </label>
      <label className="field">
        Message au propriétaire
        <textarea
          className="control"
          rows={3}
          maxLength={2000}
          placeholder="Obligatoire pour demander une correction ou rejeter"
          value={message}
          onChange={(event) => setMessage(event.target.value)}
        />
      </label>
      {error && <Notice tone="error">{error}</Notice>}
      <div className="flex flex-wrap gap-3">
        <button type="button" className="btn btn-primary" disabled={busy} onClick={() => decide("approve")}>
          Approuver
        </button>
        <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => decide("request-correction")}>
          Demander une correction
        </button>
        <button type="button" className="btn btn-danger" disabled={busy} onClick={() => decide("reject")}>
          Rejeter
        </button>
      </div>
    </article>
  );
}

export function ModerationQueue() {
  const [queue, setQueue] = useState<{ listings: ModerationListing[]; total: number } | null>(null);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [reloads, setReloads] = useState(0);

  useEffect(() => {
    let active = true;
    getModerationQueue()
      .then((result) => {
        if (active) setQueue(result);
      })
      .catch((cause: unknown) => {
        if (active) setError(cause instanceof Error ? cause.message : "Impossible de charger la file.");
      })
      .finally(() => {
        if (active) setBusy(false);
      });
    return () => {
      active = false;
    };
  }, [reloads]);

  function reload() {
    setBusy(true);
    setError(null);
    setReloads((count) => count + 1);
  }

  async function decide(id: number, decision: ModerationDecision, data: { reason_code?: string; message?: string }) {
    setBusy(true);
    setError(null);
    setNotice(null);
    try {
      await submitModerationDecision(id, decision, data);
      setNotice(DONE[decision]);
      setSelectedId(null);
      reload();
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "La décision n’a pas été enregistrée.");
      setBusy(false);
    }
  }

  const listings = queue?.listings ?? [];
  const selected = listings.find((listing) => listing.id === selectedId) ?? listings[0];

  return (
    <>
      {error && <Notice tone="error">{error}</Notice>}
      {notice && <Notice tone="success">{notice}</Notice>}
      {queue === null && !error && <p className="text-ink-soft">Chargement…</p>}
      <button type="button" className="btn btn-secondary self-start" disabled={busy} onClick={reload}>
        Actualiser la file
      </button>
      {queue && !selected && (
        <section className="card flex flex-col gap-2 p-6">
          <h2 className="title-section">La file est vide</h2>
          <p className="text-ink-soft">Toutes les annonces ont été traitées.</p>
        </section>
      )}
      {queue && selected && (
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(260px,1fr)_minmax(0,2.2fr)]">
          <nav aria-label="Annonces en attente" className="card overflow-hidden">
            <h2 className="px-5 py-4 font-semibold">En attente ({queue.total})</h2>
            <ul>
              {listings.map((listing) => (
                <li key={listing.id}>
                  <button
                    type="button"
                    aria-pressed={listing.id === selected.id}
                    onClick={() => {
                      setSelectedId(listing.id);
                      setError(null);
                      setNotice(null);
                    }}
                    className={`block w-full border-t border-hairline px-5 py-3.5 text-left text-[15px] ${
                      listing.id === selected.id ? "bg-forest-tint" : "hover:bg-page"
                    }`}
                  >
                    <strong className="block text-base">{listing.title || `Annonce n° ${listing.id}`}</strong>
                    <span className="text-ink-soft">{listing.city || "Ville non précisée"}</span>
                  </button>
                </li>
              ))}
            </ul>
          </nav>
          <ReviewPanel key={selected.id} listing={selected} busy={busy} onDecide={(decision, data) => void decide(selected.id, decision, data)} />
        </div>
      )}
    </>
  );
}
