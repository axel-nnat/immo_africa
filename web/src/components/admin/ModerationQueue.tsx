"use client";

import { useState } from "react";
import {
  getModerationQueue,
  submitModerationDecision,
} from "@/lib/api/moderation";
import type { ModerationDecision, ModerationListing } from "@/lib/api/moderation";

const REASONS = [
  ["fraud_suspected", "Suspicion de fraude"],
  ["title_unverifiable", "Titre foncier non vérifiable"],
  ["incomplete_information", "Informations incomplètes"],
  ["inappropriate_content", "Contenu inapproprié"],
  ["duplicate_listing", "Annonce en double"],
  ["unrealistic_price", "Prix irréaliste"],
  ["other", "Autre motif"],
] as const;

export function ModerationQueue() {
  const [token, setToken] = useState("");
  const [authenticated, setAuthenticated] = useState(false);
  const [listings, setListings] = useState<ModerationListing[]>([]);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [reason, setReason] = useState<string>(REASONS[0][0]);
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const selected = listings.find((listing) => listing.id === selectedId) ?? null;

  async function loadQueue(value = token) {
    if (!value.trim()) {
      setError("Saisissez un jeton administrateur.");
      return;
    }
    setBusy(true);
    setError(null);
    setNotice(null);
    try {
      const queue = await getModerationQueue(value.trim());
      setToken(value.trim());
      setAuthenticated(true);
      setListings(queue);
      setSelectedId(queue[0]?.id ?? null);
    } catch (cause) {
      setAuthenticated(false);
      setListings([]);
      setSelectedId(null);
      setError(cause instanceof Error ? cause.message : "Impossible de charger la file.");
    } finally {
      setBusy(false);
    }
  }

  async function decide(decision: ModerationDecision) {
    if (!selected) return;
    if (decision !== "approve" && message.trim().length < 5) {
      setError("Ajoutez un message d’au moins 5 caractères pour cette décision.");
      return;
    }
    setBusy(true);
    setError(null);
    setNotice(null);
    try {
      await submitModerationDecision(selected.id, decision, token, {
        ...(decision === "reject" ? { reason_code: reason } : {}),
        ...(decision !== "approve" ? { message: message.trim() } : {}),
      });
      setNotice("Décision enregistrée.");
      setMessage("");
      await loadQueue(token);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "La décision n’a pas été enregistrée.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="mx-auto w-full max-w-6xl px-4 py-8">
      <header className="mb-6">
        <h1 className="font-serif text-3xl font-medium text-ink">Modération des annonces</h1>
        <p className="mt-2 text-sm text-ink-soft">
          Accès réservé aux administrateurs. Le jeton reste en mémoire dans cet onglet et n’est pas conservé.
        </p>
      </header>

      <form
        className="mb-6 flex flex-col gap-3 rounded-[14px] border border-hairline bg-surface p-4 sm:flex-row"
        onSubmit={(event) => {
          event.preventDefault();
          void loadQueue();
        }}
      >
        <label className="flex-1 text-sm font-medium text-ink">
          Jeton API administrateur
          <input
            type="password"
            autoComplete="off"
            value={token}
            onChange={(event) => setToken(event.target.value)}
            className="mt-1 block w-full rounded-lg border border-hairline bg-white px-3 py-2 font-normal"
          />
        </label>
        <button
          type="submit"
          disabled={busy}
          className="self-end rounded-full bg-forest px-5 py-2 font-medium text-white disabled:opacity-60"
        >
          {busy ? "Chargement…" : "Charger la file"}
        </button>
      </form>

      {error && <p className="mb-4 rounded-lg bg-terracotta-tint p-3 text-sm text-terracotta" role="alert">{error}</p>}
      {notice && <p className="mb-4 rounded-lg bg-forest-tint p-3 text-sm text-forest" role="status">{notice}</p>}

      {authenticated && (
        <div className="grid gap-5 lg:grid-cols-[minmax(15rem,0.8fr)_minmax(0,1.6fr)]">
          <nav aria-label="Annonces en attente" className="rounded-[14px] border border-hairline bg-surface p-3">
            <h2 className="px-2 pb-2 font-medium text-ink">En attente ({listings.length})</h2>
            {listings.length === 0 ? (
              <p className="px-2 py-4 text-sm text-ink-soft">La file est vide.</p>
            ) : (
              <ul className="flex flex-col gap-1">
                {listings.map((listing) => (
                  <li key={listing.id}>
                    <button
                      type="button"
                      onClick={() => {
                        setSelectedId(listing.id);
                        setMessage("");
                        setError(null);
                      }}
                      aria-current={listing.id === selectedId ? "true" : undefined}
                      className="w-full rounded-lg px-3 py-2 text-left hover:bg-page aria-[current=true]:bg-forest-tint"
                    >
                      <span className="block font-medium text-ink">{listing.title || `Annonce #${listing.id}`}</span>
                      <span className="block text-sm text-ink-soft">{listing.city || "Ville non précisée"}</span>
                    </button>
                  </li>
                ))}
              </ul>
            )}
          </nav>

          {selected && (
            <article className="rounded-[14px] border border-hairline bg-surface p-5">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="font-mono text-xs text-ink-muted">Annonce #{selected.id}</p>
                  <h2 className="mt-1 font-serif text-2xl font-medium text-ink">{selected.title || "Sans titre"}</h2>
                  <p className="mt-1 text-sm text-ink-soft">
                    {selected.landmark || selected.neighborhood || selected.city || "Localisation non communiquée"}
                    {selected.neighborhood && selected.landmark ? `, ${selected.neighborhood}` : ""}
                    {selected.city ? `, ${selected.city}` : ""}
                  </p>
                </div>
                {selected.sla && (
                  <p
                    className="rounded-full bg-page px-3 py-1 text-sm font-medium"
                    aria-label={`SLA ${selected.sla.state}, ${selected.sla.elapsed_minutes} minutes écoulées`}
                  >
                    {selected.sla.state === "ok"
                      ? `${selected.sla.remaining_minutes} min restantes`
                      : selected.sla.state === "warning"
                        ? `À traiter bientôt — ${selected.sla.remaining_minutes} min`
                        : `SLA dépassé — ${selected.sla.elapsed_minutes} min`}
                  </p>
                )}
              </div>

              <p className="mt-4 whitespace-pre-wrap text-sm text-ink-soft">{selected.description || "Aucune description."}</p>
              <p className="mt-3 font-mono font-medium text-ink">
                {new Intl.NumberFormat("fr-FR").format(selected.price)} FCFA / {selected.price_period}
              </p>
              <p className="mt-2 text-sm text-ink-soft">
                {selected.photo_urls.length} photo(s), {selected.media.failed_count} média(s) en échec
                {selected.video_url ? ", vidéo présente" : ""}
              </p>
              {selected.flags.length > 0 && (
                <ul className="mt-3 flex flex-wrap gap-2" aria-label="Signaux de risque">
                  {selected.flags.map((flag) => (
                    <li key={flag.code} className="rounded-full bg-page px-3 py-1 text-xs text-ink-soft">
                      {flag.label_fr} (+{flag.points})
                    </li>
                  ))}
                </ul>
              )}

              <label className="mt-5 block text-sm font-medium text-ink">
                Motif du rejet
                <select
                  value={reason}
                  onChange={(event) => setReason(event.target.value)}
                  className="mt-1 block w-full rounded-lg border border-hairline bg-white px-3 py-2"
                >
                  {REASONS.map(([code, label]) => <option key={code} value={code}>{label}</option>)}
                </select>
              </label>
              <label className="mt-3 block text-sm font-medium text-ink">
                Message au propriétaire (obligatoire pour rejeter ou demander une correction)
                <textarea
                  value={message}
                  onChange={(event) => setMessage(event.target.value)}
                  minLength={5}
                  maxLength={2000}
                  rows={3}
                  className="mt-1 block w-full rounded-lg border border-hairline bg-white px-3 py-2 font-normal"
                />
              </label>

              <div className="mt-5 flex flex-wrap gap-2">
                <button type="button" disabled={busy} onClick={() => void decide("approve")} className="rounded-full bg-forest px-4 py-2 text-sm font-medium text-white disabled:opacity-60">
                  Approuver
                </button>
                <button type="button" disabled={busy} onClick={() => void decide("request-correction")} className="rounded-full border border-hairline px-4 py-2 text-sm font-medium text-ink disabled:opacity-60">
                  Demander une correction
                </button>
                <button type="button" disabled={busy} onClick={() => void decide("reject")} className="rounded-full bg-terracotta px-4 py-2 text-sm font-medium text-white disabled:opacity-60">
                  Rejeter
                </button>
              </div>
            </article>
          )}
        </div>
      )}
    </section>
  );
}
